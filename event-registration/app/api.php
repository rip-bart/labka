<?php
declare(strict_types=1);

/*
 * REST API (JSON)
 *  GET    /api/events                     — список мероприятий (?q=, ?page=)
 *  GET    /api/events/{id}                — одно мероприятие
 *  POST   /api/events                     — создать          (admin)
 *  PUT    /api/events/{id}                — изменить         (admin)
 *  DELETE /api/events/{id}                — удалить          (admin)
 *  POST   /api/events/{id}/register       — зарегистрироваться (любой пользователь с токеном)
 *  GET    /api/events/{id}/participants   — список участников (admin)
 *  GET    /api/my/tickets                 — мои билеты (пользователь с токеном)
 * Авторизация: заголовок  Authorization: Bearer <токен из профиля>
 */

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function jsonResponse(mixed $data, int $code = 200): never
{
    http_response_code($code);
    if ($code !== 204) {
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    }
    exit;
}

function apiUser(): ?array
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (!preg_match('/^Bearer\s+([a-f0-9]{64})$/i', trim($header), $m)) {
        return null;
    }
    return userByApiToken($m[1]);
}

function requireApiUser(): array
{
    return apiUser() ?? jsonResponse(['error' => 'Требуется авторизация (Bearer token).'], 401);
}

function requireApiAdmin(): array
{
    $user = requireApiUser();
    if ($user['role'] !== 'admin') {
        jsonResponse(['error' => 'Доступ запрещён: нужна роль admin.'], 403);
    }
    return $user;
}

function jsonInput(): array
{
    $data = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($data)) {
        jsonResponse(['error' => 'Тело запроса должно быть корректным JSON.'], 400);
    }
    return $data;
}

function eventToJson(array $e): array
{
    return [
        'id' => (int)$e['id'], 'title' => $e['title'], 'description' => $e['description'],
        'location' => $e['location'], 'starts_at' => $e['starts_at'],
        'capacity' => (int)$e['capacity'], 'registered' => (int)$e['registered'],
        'free_seats' => max(0, (int)$e['capacity'] - (int)$e['registered']),
        'price' => (float)$e['price'], 'status' => $e['status'],
    ];
}

$method = $_SERVER['REQUEST_METHOD'];
$parts  = array_values(array_filter(explode('/', substr($path, 4)), 'strlen')); // после "/api"

try {
    // GET /api/my/tickets
    if ($parts === ['my', 'tickets']) {
        $method === 'GET' || jsonResponse(['error' => 'Метод не поддерживается.'], 405);
        $user = requireApiUser();
        jsonResponse(['data' => ticketsByUser($user['id'])]);
    }

    if (($parts[0] ?? '') !== 'events' || count($parts) > 3) {
        jsonResponse(['error' => 'Маршрут не найден.'], 404);
    }
    $id = null;
    if (isset($parts[1])) {
        ctype_digit($parts[1]) || jsonResponse(['error' => 'Некорректный ID.'], 404);
        $id = (int)$parts[1];
    }
    $sub = $parts[2] ?? null;

    // ----- /api/events -----
    if ($id === null) {
        if ($method === 'GET') {
            $viewer = apiUser();
            $status = ($viewer['role'] ?? '') === 'admin' ? (string)($_GET['status'] ?? '') : 'published';
            $page = max(1, (int)($_GET['page'] ?? 1));
            [$rows, $total] = eventList(trim((string)($_GET['q'] ?? '')), $status, (string)($_GET['sort'] ?? 'date_asc'), $page, 10);
            jsonResponse(['data' => array_map('eventToJson', $rows), 'meta' => ['page' => $page, 'per_page' => 10, 'total' => $total]]);
        }
        if ($method === 'POST') {
            $admin = requireApiAdmin();
            [$d, $errors] = eventValidate(jsonInput());
            $errors && jsonResponse(['error' => 'Ошибка валидации.', 'fields' => $errors], 422);
            $newId = eventCreate($d, $admin['id']);
            jsonResponse(['data' => eventToJson(eventFind($newId))], 201);
        }
        jsonResponse(['error' => 'Метод не поддерживается.'], 405);
    }

    // ----- /api/events/{id}/register и /participants -----
    if ($sub === 'register') {
        $method === 'POST' || jsonResponse(['error' => 'Метод не поддерживается.'], 405);
        $user = requireApiUser();
        $raw = file_get_contents('php://input');
        $input = $raw === '' || $raw === false ? [] : jsonInput();
        $phone = trim((string)($input['phone'] ?? ''));
        validatePhone($phone) || jsonResponse(['error' => 'Ошибка валидации.', 'fields' => ['phone' => 'Некорректный телефон.']], 422);
        try {
            jsonResponse(['data' => registerForEvent($id, $user, $phone)], 201);
        } catch (RegistrationException $ex) {
            jsonResponse(['error' => $ex->getMessage()], $ex->getCode());
        }
    }
    if ($sub === 'participants') {
        $method === 'GET' || jsonResponse(['error' => 'Метод не поддерживается.'], 405);
        requireApiAdmin();
        eventFind($id) ?? jsonResponse(['error' => 'Мероприятие не найдено.'], 404);
        jsonResponse(['data' => participantsByEvent($id)]);
    }
    if ($sub !== null) {
        jsonResponse(['error' => 'Маршрут не найден.'], 404);
    }

    // ----- /api/events/{id} -----
    if ($method === 'GET') {
        $event = eventFind($id);
        if (!$event || ($event['status'] === 'draft' && (apiUser()['role'] ?? '') !== 'admin')) {
            jsonResponse(['error' => 'Мероприятие не найдено.'], 404);
        }
        jsonResponse(['data' => eventToJson($event)]);
    }
    if ($method === 'PUT') {
        requireApiAdmin();
        $event = eventFind($id) ?? jsonResponse(['error' => 'Мероприятие не найдено.'], 404);
        // PUT допускает частичное обновление: недостающие поля берём из текущей записи
        [$d, $errors] = eventValidate(jsonInput() + $event);
        $errors && jsonResponse(['error' => 'Ошибка валидации.', 'fields' => $errors], 422);
        eventUpdate($id, $d);
        jsonResponse(['data' => eventToJson(eventFind($id))]);
    }
    if ($method === 'DELETE') {
        requireApiAdmin();
        eventDelete($id) || jsonResponse(['error' => 'Мероприятие не найдено.'], 404);
        jsonResponse(null, 204);
    }
    jsonResponse(['error' => 'Метод не поддерживается.'], 405);
} catch (Throwable $ex) {
    error_log((string)$ex);
    jsonResponse(['error' => 'Внутренняя ошибка сервера.'], 500);
}
