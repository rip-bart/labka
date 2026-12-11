<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/config/database.php';
loadEnv(BASE_PATH . '/.env');

date_default_timezone_set(env('APP_TIMEZONE', 'Asia/Almaty'));

// Ошибки: в production не показываем, только пишем в журнал (вне public/)
$isProduction = env('APP_ENV') === 'production';
error_reporting(E_ALL);
ini_set('display_errors', $isProduction ? '0' : '1');
ini_set('log_errors', '1');
ini_set('error_log', BASE_PATH . '/storage/logs/app.log');

require BASE_PATH . '/app/helpers.php';
require BASE_PATH . '/app/Models/User.php';
require BASE_PATH . '/app/Models/Event.php';
require BASE_PATH . '/app/Models/Registration.php';
