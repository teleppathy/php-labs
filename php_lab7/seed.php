<?php

declare(strict_types=1);

/**
 * Генератор тестових даних для навантажувального тестування.
 *
 * Запуск:  php seed.php [кількість]        (за замовчуванням 2000)
 *     або  http://localhost/practicum07/seed.php?count=2000
 *
 * Повторний запуск спочатку видаляє раніше згенеровані статті («Тестова стаття #…»),
 * тому кількість рядків завжди передбачувана. Початкові 6 статей із schema.sql не чіпаються.
 */

$isCli = PHP_SAPI === 'cli';
if (!$isCli) {
    header('Content-Type: text/plain; charset=utf-8');
}

$count = (int) ($isCli ? ($argv[1] ?? 2000) : ($_GET['count'] ?? 2000));
$count = max(1, min($count, 50000));

$pdo = require __DIR__ . '/db.php';

$firstNames = ['Олена', 'Андрій', 'Ірина', 'Максим', 'Софія', 'Дмитро', 'Наталія', 'Богдан', 'Марія', 'Олег'];
$lastNames = ['Коваленко', 'Мельник', 'Бондар', 'Шевченко', 'Ткаченко'];

$authors = [];
foreach ($firstNames as $first) {
    foreach ($lastNames as $last) {
        $authors[] = "{$first} {$last}";
    }
}
$authors = array_slice($authors, 0, 40); // 40 різних авторів

mt_srand(7); // фіксоване зерно: дані однакові при кожному запуску

$pdo->beginTransaction();
$pdo->exec("DELETE FROM articles WHERE title LIKE 'Тестова стаття #%'");

$batchSize = 500;
$inserted = 0;

for ($offset = 1; $offset <= $count; $offset += $batchSize) {
    $rows = [];
    $params = [];
    $end = min($offset + $batchSize - 1, $count);

    for ($n = $offset; $n <= $end; $n++) {
        $rows[] = '(?, ?, ?, ?)';
        $params[] = "Тестова стаття #{$n}";
        $params[] = "Автоматично згенерований текст статті №{$n} для навантажувального тестування вебзастосунку.";
        $params[] = $authors[mt_rand(0, count($authors) - 1)];
        $params[] = date('Y-m-d', strtotime('-' . mt_rand(0, 730) . ' days'));
    }

    $stmt = $pdo->prepare(
        'INSERT INTO articles (title, content, author, published_at) VALUES ' . implode(',', $rows)
    );
    $stmt->execute($params);
    $inserted += count($rows);
}

$pdo->commit();

require_once __DIR__ . '/lib/cache.php';
FileCache::clear(); // дані змінилися — скидаємо кеш

$total = (int) $pdo->query('SELECT COUNT(*) FROM articles')->fetchColumn();
$authorsCount = (int) $pdo->query('SELECT COUNT(DISTINCT author) FROM articles')->fetchColumn();

echo "Додано тестових статей: {$inserted}\n";
echo "Усього статей у таблиці: {$total}\n";
echo "Унікальних авторів: {$authorsCount}\n";
echo 'Очікувана кількість SQL-запитів у режимі slow (N+1): ' . ($total + 1) . "\n";
