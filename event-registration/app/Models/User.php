<?php
declare(strict_types=1);

function validateRegistration(array $in): array
{
    $data = [
        'name'  => trim((string)($in['name'] ?? '')),
        'email' => mb_strtolower(trim((string)($in['email'] ?? ''))),
    ];
    $password = (string)($in['password'] ?? '');
    $confirm  = (string)($in['password_confirm'] ?? '');
    $errors = [];

    $len = mb_strlen($data['name']);
    if ($len < 2 || $len > 100) {
        $errors['name'] = 'Имя: от 2 до 100 символов.';
    }
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Введите корректный email.';
    }
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors['password'] = 'Пароль: минимум 8 символов, буквы и цифры.';
    }
    if ($password !== $confirm) {
        $errors['password_confirm'] = 'Пароли не совпадают.';
    }
    $data['password'] = $password;
    return [$data, $errors];
}

function userFindByEmail(string $email): ?array
{
    $st = db()->prepare('SELECT * FROM users WHERE email = ?');
    $st->execute([mb_strtolower(trim($email))]);
    return $st->fetch() ?: null;
}

function userCreate(string $name, string $email, string $password, string $role = 'user'): int
{
    $st = db()->prepare('INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, ?)');
    $st->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
    return (int)db()->lastInsertId();
}

// API-токен: пользователю показываем один раз, в БД храним только SHA-256 хэш
function apiTokenCreate(int $userId, int $days = 30): string
{
    $token = bin2hex(random_bytes(32));
    $st = db()->prepare('INSERT INTO api_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)');
    $st->execute([$userId, hash('sha256', $token), date('Y-m-d H:i:s', strtotime("+$days days"))]);
    return $token;
}

function userByApiToken(string $token): ?array
{
    $st = db()->prepare(
        'SELECT u.id, u.name, u.email, u.role FROM api_tokens t
         JOIN users u ON u.id = t.user_id
         WHERE t.token_hash = ? AND t.expires_at > NOW()'
    );
    $st->execute([hash('sha256', $token)]);
    return $st->fetch() ?: null;
}
