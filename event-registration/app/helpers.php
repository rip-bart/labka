<?php
declare(strict_types=1);

// ---------- Сессия ----------
function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,                              // JS не видит cookie
        'samesite' => 'Lax',                             // защита от CSRF через сторонние сайты
        'secure'   => env('APP_ENV') === 'production',   // только HTTPS в production
    ]);
    session_start();
}

// ---------- XSS: экранирование вывода ----------
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ---------- CSRF ----------
function csrfToken(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

function verifyCsrf(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(419);
        render('errors/error', ['title' => '419', 'message' => 'Срок действия формы истёк или CSRF-токен неверный. Обновите страницу.']);
        exit;
    }
}

// ---------- Пользователь и роли ----------
function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function isAdmin(): bool
{
    return (currentUser()['role'] ?? '') === 'admin';
}

function requireLogin(): array
{
    $user = currentUser();
    if (!$user) {
        flash('error', 'Сначала войдите в систему.');
        redirect('/login');
    }
    return $user;
}

function requireAdmin(): array
{
    $user = requireLogin();
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        render('errors/error', ['title' => '403', 'message' => '403 Forbidden: доступ только для администратора.']);
        exit;
    }
    return $user;
}

// ---------- Разное ----------
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function flash(string $type, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['flash'][$type] = $message;
        return null;
    }
    $value = $_SESSION['flash'][$type] ?? null;
    unset($_SESSION['flash'][$type]);
    return $value;
}

function render(string $view, array $data = []): void
{
    extract($data);
    $viewFile = BASE_PATH . '/app/Views/' . $view . '.php';
    require BASE_PATH . '/app/Views/layout.php';
}

function notFound(): never
{
    http_response_code(404);
    render('errors/error', ['title' => '404', 'message' => '404: страница не найдена.']);
    exit;
}

function formatDate(string $dt): string
{
    return date('d.m.Y H:i', strtotime($dt));
}

function statusLabel(string $status): string
{
    return [
        'draft' => 'Черновик', 'published' => 'Открыта регистрация', 'cancelled' => 'Отменено',
        'active' => 'Активен', 'used' => 'Использован',
    ][$status] ?? $status;
}
