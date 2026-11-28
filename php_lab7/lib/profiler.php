<?php

declare(strict_types=1);

/**
 * Простий профайлер: час виконання (microtime), пікова пам'ять і лічильник SQL-запитів.
 * Увімкнення виводу в JSON: параметр ?profile=1.
 */
final class Profiler
{
    private static float $start = 0.0;
    private static int $queries = 0;

    public static function start(): void
    {
        self::$start = microtime(true);
        self::$queries = 0;
    }

    public static function countQuery(): void
    {
        self::$queries++;
    }

    public static function enabled(): bool
    {
        return ($_GET['profile'] ?? '') === '1';
    }

    /** @return array{time_ms: float, peak_memory_mb: float, sql_queries: int} */
    public static function snapshot(): array
    {
        return [
            'time_ms'        => round((microtime(true) - self::$start) * 1000, 2),
            'peak_memory_mb' => round(memory_get_peak_usage(true) / 1024 / 1024, 2),
            'sql_queries'    => self::$queries,
        ];
    }
}
