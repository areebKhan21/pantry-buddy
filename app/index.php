<?php
require_once __DIR__ . '/includes/auth.php';
header('Content-Type: text/html; charset=utf-8');

switch (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH)) {
    case '/':
    case '/index.php':
    case '/home.php':
    case '/inventory.php':
        require __DIR__ . '/pages/inventory.php';
        break;
    case '/login.php':
        require __DIR__ . '/pages/login.php';
        break;
    case '/recipes.php':
        require __DIR__ . '/pages/recipes.php';
        break;
    case '/notifications.php':
        require __DIR__ . '/pages/notifications.php';
        break;
    case '/register.php':
        require __DIR__ . '/pages/register.php';
        break;
    case '/logout.php':
        require __DIR__ . '/pages/logout.php';
        break;
    case '/add_food.php':
        require __DIR__ . '/pages/add_food.php';
        break;
    case '/edit_food.php':
        require __DIR__ . '/pages/edit_food.php';
        break;
    case '/delete_food.php':
        require __DIR__ . '/pages/delete_food.php';
        break;
    case '/consume_food.php':
        require __DIR__ . '/pages/consume_food.php';
        break;
    case '/consumption.php':
        require __DIR__ . '/pages/consumption.php';
        break;
    default:
        http_response_code(404);
        exit('Not Found');
}
