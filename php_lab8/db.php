<?php

declare(strict_types=1);

/**
 * Підключення до бази даних через PDO (та сама БД practicum4, що й у практикумах №4–7).
 * Використання: db()->prepare(...). Помилки підключення не показуються користувачу:
 * виняток потрапляє в глобальний обробник (lib/bootstrap.php), який пише деталі в лог.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=localhost;dbname=practicum4;charset=utf8mb4',
            'root',
            '',
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }

    return $pdo;
}
