<?php
declare(strict_types=1);

function showRegister(): void
{
    render('auth/register', ['title' => 'Регистрация', 'errors' => []]);
}

function handleRegister(): void
{
    verifyCsrf();
    [$d, $errors] = validateRegistration($_POST);
    if (!$errors && userFindByEmail($d['email'])) {
        $errors['email'] = 'Пользователь с таким email уже существует.';
    }
    if ($errors) {
        http_response_code(422);
        render('auth/register', ['title' => 'Регистрация', 'errors' => $errors]);
        return;
    }
    userCreate($d['name'], $d['email'], $d['password']); // роль всегда user
    flash('success', 'Аккаунт создан. Теперь войдите.');
    redirect('/login');
}

function showLogin(): void
{
    render('auth/login', ['title' => 'Вход', 'error' => null]);
}

function handleLogin(): void
{
    verifyCsrf();
    $user = userFindByEmail((string)($_POST['email'] ?? ''));
    if (!$user || !password_verify((string)($_POST['password'] ?? ''), $user['password_hash'])) {
        http_response_code(401);
        render('auth/login', ['title' => 'Вход', 'error' => 'Неверный email или пароль.']);
        return;
    }
    session_regenerate_id(true); // защита от фиксации сессии
    $_SESSION['user'] = ['id' => (int)$user['id'], 'name' => $user['name'], 'email' => $user['email'], 'role' => $user['role']];
    unset($_SESSION['csrf']);
    flash('success', 'Добро пожаловать, ' . $user['name'] . '!');
    redirect('/');
}

function handleLogout(): void
{
    verifyCsrf();
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    session_destroy();
    redirect('/login');
}

function showProfile(?string $newToken = null): void
{
    $user = requireLogin();
    render('profile', ['title' => 'Профиль', 'user' => $user, 'newToken' => $newToken]);
}

function createApiToken(): void
{
    $user = requireLogin();
    verifyCsrf();
    showProfile(apiTokenCreate($user['id']));
}
