<?php
declare(strict_types=1);

// Встроенный сервер PHP: статические файлы (css) отдаём как есть
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

require dirname(__DIR__) . '/app/bootstrap.php';

$path = rtrim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/', '/') ?: '/';

if ($path === '/api' || str_starts_with($path, '/api/')) {
    require BASE_PATH . '/app/api.php';
    exit;
}

startSecureSession();
try {
    require BASE_PATH . '/routes/web.php';
} catch (Throwable $ex) {
    error_log((string)$ex);
    http_response_code(500);
    $msg = env('APP_ENV') === 'production' ? 'Внутренняя ошибка сервера.' : $ex->getMessage();
    render('errors/error', ['title' => '500', 'message' => $msg]);
}
