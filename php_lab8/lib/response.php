<?php

declare(strict_types=1);

/**
 * Єдиний формат відповідей API:
 *   успіх:   {"success": true,  "data": ...}
 *   помилка: {"success": false, "error": "..."}
 */

function sendSuccess(int $code, mixed $data): void
{
    http_response_code($code);
    echo json_encode(['success' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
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

/** Рядковий параметр: null, якщо його немає; масив/число/об'єкт → 400 (а не «Array» у запиті). */
function stringParam(array $source, string $key): ?string
{
    if (!array_key_exists($key, $source) || $source[$key] === null) {
        return null;
    }

    if (!is_string($source[$key])) {
        sendError(400, "Параметр {$key} має бути рядком.");
    }

    return trim($source[$key]);
}

/** id: null, якщо параметра немає; некоректний → 400. */
function parseId(mixed $value): ?int
{
    if ($value === null || $value === '') {
        return null;
    }

    $id = toPositiveInt($value);
    if ($id === null) {
        sendError(400, 'Параметр id має бути додатним цілим числом.');
    }

    return $id;
}
