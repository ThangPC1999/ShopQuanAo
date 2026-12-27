<?php
declare(strict_types=1);
define('ROOT', dirname(__DIR__));
date_default_timezone_set('Asia/Ho_Chi_Minh');
mb_internal_encoding('UTF-8');
require __DIR__ . '/helpers.php';
require __DIR__ . '/orders.php';

if (!is_file(ROOT . '/config.php')) redirect('install.php');
$config = require ROOT . '/config.php';

set_exception_handler(function (Throwable $t) {
    error_log((string)$t);
    fail_page(500, 'Hệ thống đang gặp sự cố. Vui lòng thử lại sau ít phút.');
});

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');

session_name('shopsid');
session_set_cookie_params([
    'path' => base_path() . '/', 'httponly' => true, 'samesite' => 'Lax',
    'secure' => ($_SERVER['HTTPS'] ?? 'off') !== 'off' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https',
]);
ini_set('session.use_strict_mode', '1');
session_start();
