<?php
declare(strict_types=1);

// Ошибка бизнес-логики регистрации (код = HTTP-статус для API)
class RegistrationException extends RuntimeException {}

function validatePhone(string $phone): bool
{
    return $phone === '' || (bool)preg_match('/^\+?[0-9\s\-()]{7,20}$/', $phone);
}

function participantForUser(array $user, string $phone): int
{
    $st = db()->prepare('SELECT id FROM participants WHERE user_id = ?');
    $st->execute([$user['id']]);
    $id = $st->fetchColumn();
    if ($id) {
        if ($phone !== '') {
            db()->prepare('UPDATE participants SET phone = ? WHERE id = ?')->execute([$phone, $id]);
        }
        return (int)$id;
    }
    $st = db()->prepare('INSERT INTO participants (user_id, full_name, email, phone) VALUES (?, ?, ?, ?)');
    $st->execute([$user['id'], $user['name'], $user['email'], $phone ?: null]);
    return (int)db()->lastInsertId();
}

// Регистрация на мероприятие в транзакции (FOR UPDATE защищает от превышения мест)
function registerForEvent(int $eventId, array $user, string $phone = ''): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare('SELECT id, status, starts_at, capacity FROM events WHERE id = ? FOR UPDATE');
        $st->execute([$eventId]);
        $event = $st->fetch();
        if (!$event) {
            throw new RegistrationException('Мероприятие не найдено.', 404);
        }
        if ($event['status'] !== 'published') {
            throw new RegistrationException('Регистрация на это мероприятие закрыта.', 409);
        }
        if (strtotime($event['starts_at']) <= time()) {
            throw new RegistrationException('Мероприятие уже началось или прошло.', 409);
        }

        $participantId = participantForUser($user, $phone);

        $st = $pdo->prepare('SELECT id, status FROM tickets WHERE event_id = ? AND participant_id = ?');
        $st->execute([$eventId, $participantId]);
        $existing = $st->fetch();
        if ($existing && $existing['status'] !== 'cancelled') {
            throw new RegistrationException('Вы уже зарегистрированы на это мероприятие.', 409);
        }

        $st = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE event_id = ? AND status <> 'cancelled'");
        $st->execute([$eventId]);
        if ((int)$st->fetchColumn() >= (int)$event['capacity']) {
            throw new RegistrationException('Свободных мест нет.', 409);
        }

        $code = strtoupper(bin2hex(random_bytes(6)));
        if ($existing) { // повторная регистрация после отмены
            $pdo->prepare("UPDATE tickets SET status = 'active', code = ? WHERE id = ?")->execute([$code, $existing['id']]);
            $ticketId = (int)$existing['id'];
        } else {
            $pdo->prepare('INSERT INTO tickets (event_id, participant_id, code) VALUES (?, ?, ?)')
                ->execute([$eventId, $participantId, $code]);
            $ticketId = (int)$pdo->lastInsertId();
        }
        $pdo->commit();
        return ['id' => $ticketId, 'event_id' => $eventId, 'code' => $code, 'status' => 'active'];
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}

function participantsByEvent(int $eventId): array
{
    $st = db()->prepare(
        'SELECT t.id AS ticket_id, t.code, t.status, t.created_at, p.full_name, p.email, p.phone
         FROM tickets t JOIN participants p ON p.id = t.participant_id
         WHERE t.event_id = ? ORDER BY t.created_at'
    );
    $st->execute([$eventId]);
    return $st->fetchAll();
}

function ticketsByUser(int $userId): array
{
    $st = db()->prepare(
        'SELECT t.id, t.code, t.status, e.id AS event_id, e.title, e.starts_at, e.location
         FROM tickets t
         JOIN participants p ON p.id = t.participant_id
         JOIN events e ON e.id = t.event_id
         WHERE p.user_id = ? ORDER BY e.starts_at'
    );
    $st->execute([$userId]);
    return $st->fetchAll();
}

function userTicketForEvent(int $userId, int $eventId): ?array
{
    $st = db()->prepare(
        "SELECT t.* FROM tickets t JOIN participants p ON p.id = t.participant_id
         WHERE p.user_id = ? AND t.event_id = ? AND t.status <> 'cancelled'"
    );
    $st->execute([$userId, $eventId]);
    return $st->fetch() ?: null;
}

function ticketCancel(int $ticketId, int $userId): bool
{
    $st = db()->prepare(
        "UPDATE tickets t JOIN participants p ON p.id = t.participant_id
         SET t.status = 'cancelled' WHERE t.id = ? AND p.user_id = ? AND t.status = 'active'"
    );
    $st->execute([$ticketId, $userId]);
    return $st->rowCount() > 0;
}
