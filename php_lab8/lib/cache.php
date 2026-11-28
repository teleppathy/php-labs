<?php

declare(strict_types=1);

/**
 * Файловий кеш із часом життя (TTL). Файли лежать у тимчасовій теці системи.
 * Усі ключі мають префікс articles_, тому clear() скидає весь кеш статей одним викликом.
 */
final class FileCache
{
    private static function dir(): string
    {
        $dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'practicum07_cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        return $dir;
    }

    private static function path(string $key): string
    {
        return self::dir() . DIRECTORY_SEPARATOR . 'articles_' . preg_replace('/[^a-z0-9_]/i', '_', $key) . '.json';
    }

    /** Повертає збережений масив або null, якщо кешу немає чи його TTL минув. */
    public static function get(string $key, int $ttlSeconds): ?array
    {
        $file = self::path($key);
        clearstatcache(true, $file);

        if (!is_file($file) || (time() - (int) filemtime($file)) >= $ttlSeconds) {
            return null;
        }

        $json = @file_get_contents($file);
        if ($json === false) {
            return null;
        }

        $data = json_decode($json, true);

        return is_array($data) ? $data : null;
    }

    public static function set(string $key, array $value): void
    {
        @file_put_contents(self::path($key), json_encode($value, JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    /** Інвалідація: видаляє весь кеш статей. Повертає кількість видалених файлів. */
    public static function clear(): int
    {
        $removed = 0;
        foreach (glob(self::dir() . DIRECTORY_SEPARATOR . 'articles_*.json') ?: [] as $file) {
            if (@unlink($file)) {
                $removed++;
            }
        }

        return $removed;
    }
}
