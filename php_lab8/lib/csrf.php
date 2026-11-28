<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

/**
 * CSRF-захист: випадковий токен, прив'язаний до сесії користувача.
 * Форма надсилає його в полі csrf_token, AJAX/API — у заголовку X-CSRF-Token.
 */

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/** Приховане поле для HTML-форм. */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/** Порівняння в постійний час; не-рядок (масив тощо) вважається недійсним. */
function csrfTokenIsValid(mixed $submitted): bool
{
    $expected = $_SESSION['csrf_token'] ?? '';

    return is_string($submitted)
        && is_string($expected)
        && $expected !== ''
        && hash_equals($expected, $submitted);
}

/** Для HTML-обробників (POST-форм): недійсний токен → 403 і зупинка. */
function requireCsrf(): void
{
    if (csrfTokenIsValid($_POST['csrf_token'] ?? null)) {
        return;
    }

    error_log('[csrf] Відхилено запит без дійсного токена: ' . ($_SERVER['REQUEST_URI'] ?? ''));

    http_response_code(403);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="uk"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>403 — Недійсний CSRF-токен</title><link rel="stylesheet" href="style.css"></head>'
        . '<body><main class="container"><h1>403 — Недійсний CSRF-токен</h1>'
        . '<p>Дію не виконано: запит не містить дійсного токена безпеки. '
        . 'Поверніться на головну сторінку, оновіть її й повторіть дію.</p>'
        . '<p><a href="index.php">На головну</a></p></main></body></html>';
    exit;
}
