<?php

declare(strict_types=1);

/**
 * Спільний «старт» для всіх сторінок і для API:
 *  - помилки PHP не показуємо користувачу, а пишемо в лог (error_log);
 *  - будь-який неперехоплений виняток (зокрема PDOException) дає загальне повідомлення;
 *  - захисні HTTP-заголовки (зокрема Content-Security-Policy як додатковий захист від XSS);
 *  - безпечні параметри cookie сесії (HttpOnly, SameSite) і запуск сесії для CSRF-токена.
 */

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

function handleUncaught(Throwable $e): void
{
    // Деталі — лише в лог
    error_log(sprintf('[%s] %s in %s:%d', get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()));

    if (!headers_sent()) {
        http_response_code(500);
    }

    if (defined('API_REQUEST')) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode(
            ['success' => false, 'error' => 'Внутрішня помилка сервера. Спробуйте пізніше.'],
            JSON_UNESCAPED_UNICODE
        );
        return;
    }

    if (!headers_sent()) {
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!DOCTYPE html><html lang="uk"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>Помилка</title><link rel="stylesheet" href="style.css"></head>'
        . '<body><main class="container"><h1>Щось пішло не так</h1>'
        . '<p>Сталася внутрішня помилка. Спробуйте повторити дію пізніше.</p>'
        . '<p><a href="index.php">На головну</a></p></main></body></html>';
}

set_exception_handler('handleUncaught');

// Захисні заголовки
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");

// Сесія
session_name('practicum8_sid');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/cache.php';
require_once __DIR__ . '/../db.php';
require_once __DIR__ . '/../classes/ArticleRepository.php';
