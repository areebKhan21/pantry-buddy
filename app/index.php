<?php
require_once __DIR__ . '/includes/auth.php';
header('Content-Type: text/html; charset=utf-8');

switch (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)) {
    case '/':
    case '/index.php':
    case '/home.php':
        require __DIR__ . '/pages/home.php';
        break;
    case '/login.php':
        require __DIR__ . '/pages/login.php';
        break;
    case '/register.php':
        require __DIR__ . '/pages/register.php';
        break;
    case '/logout.php':
        require __DIR__ . '/pages/logout.php';
        break;
    default:
        http_response_code(404);
        exit('Not Found');
}
