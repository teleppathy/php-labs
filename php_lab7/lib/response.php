<?php

declare(strict_types=1);

require_once __DIR__ . '/profiler.php';

/**
 * Єдиний формат відповідей API:
 *   успіх:   {"success": true,  "data": ..., "meta": {...}}   (meta — лише при ?profile=1)
 *   помилка: {"success": false, "error": "..."}
 *
 * Заголовки X-Response-Time-Ms та X-SQL-Queries додаються до кожної успішної відповіді.
 */

function sendSuccess(int $code, mixed $data, array $meta = []): void
{
    $snap = Profiler::snapshot();
    header('X-Response-Time-Ms: ' . $snap['time_ms']);
    header('X-SQL-Queries: ' . $snap['sql_queries']);

    $payload = ['success' => true, 'data' => $data];

    if (Profiler::enabled()) {
        $payload['meta'] = array_merge($snap, $meta);
        error_log(sprintf(
            '[api] %s: час %.2f мс, пам\'ять %.2f МБ, SQL-запитів: %d',
            $_SERVER['REQUEST_URI'] ?? '',
            $snap['time_ms'],
            $snap['peak_memory_mb'],
            $snap['sql_queries']
        ));
    }

    http_response_code($code);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function sendError(int $code, string $message): void
{
    http_response_code($code);
    echo json_encode(['success' => false, 'error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

/** JSON-тіло (php://input) або $_POST; некоректний JSON → 400. */
function readInput(): array
{
    $raw = (string) file_get_contents('php://input');
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if ($raw !== '' && stripos($contentType, 'application/json') !== false) {
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            sendError(400, 'Некоректний JSON у тілі запиту.');
        }
        return $data;
    }

    return $_POST;
}

/**
 * Безпечно читає рядковий параметр із $_GET або з тіла запиту.
 * Повертає null, якщо параметра немає; обрізає пробіли по краях.
 * Якщо значення не є рядком (масив author[]=..., title[]=..., число, об'єкт у JSON) — відповідає 400.
 */
function stringParam(array $source, string $key): ?string
{
    if (!array_key_exists($key, $source) || $source[$key] === null) {
        return null;
    }

    if (!is_string($source[$key])) {
        sendError(400, "Поле {$key} має бути рядком.");
    }

    return trim($source[$key]);
}

/** Додатне ціле з параметра; null, якщо параметра немає; інакше 400. */
function parseId(mixed $value): ?int
{
    if ($value === null || $value === '') {
        return null;
    }

    if (!is_scalar($value) || !ctype_digit((string) $value) || (int) $value <= 0) {
        sendError(400, 'Параметр id має бути додатним цілим числом.');
    }

    return (int) $value;
}
