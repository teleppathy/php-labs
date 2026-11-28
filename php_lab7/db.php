<?php

declare(strict_types=1);

require_once __DIR__ . '/classes/CountingPDO.php';

/**
 * Підключення до бази даних через PDO (та сама БД practicum4, що й у практикумах №4–6).
 * Повертає CountingPDO — звичайний PDO з лічильником SQL-запитів.
 * У разі помилки підключення віддає JSON із кодом 500.
 */

$dsn = 'mysql:host=localhost;dbname=practicum4;charset=utf8mb4';
$user = 'root';
$password = '';

try {
    return new CountingPDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_STATEMENT_CLASS    => [CountingStatement::class],
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(
        ['success' => false, 'error' => 'Не вдалося підключитися до бази даних. Перевірте, що MySQL запущено і база practicum4 створена (schema.sql).'],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}
