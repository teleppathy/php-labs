<?php

declare(strict_types=1);

/** Екранування тексту для безпечного виводу в HTML (текст і значення атрибутів). */
function e(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatDate(string $date): string
{
    $timestamp = strtotime($date);

    return $timestamp === false ? '' : date('d.m.Y', $timestamp);
}

function truncateText(string $text, int $length = 60): string
{
    if (mb_strlen($text) <= $length) {
        return $text;
    }

    return rtrim(mb_substr($text, 0, $length)) . '…';
}

/** Перевіряє, що рядок — коректна дата у форматі рррр-мм-дд. */
function isValidDate(string $date): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $date);

    return $d !== false && $d->format('Y-m-d') === $date;
}

/** Додатне ціле з цілого або рядка з цифр; усе інше (масив, "abc", 0, -1) → null. */
function toPositiveInt(mixed $value): ?int
{
    if (is_int($value)) {
        return $value > 0 ? $value : null;
    }

    if (is_string($value) && ctype_digit($value) && (int) $value > 0) {
        return (int) $value;
    }

    return null;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Одноразове повідомлення для наступної сторінки (зберігається в сесії). */
function flash(string $type, string $text): void
{
    $_SESSION['flash'] = ['type' => $type === 'success' ? 'success' : 'error', 'text' => $text];
}

function takeFlash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return is_array($flash) ? $flash : null;
}

/** Дії, що змінюють дані, приймаються лише методом POST. */
function requirePost(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Метод не підтримується: ця дія виконується лише через POST-форму на сторінці застосунку.';
        exit;
    }
}

/** Лише рядкові значення форми (для повернення введених даних у форму після помилки). */
function oldInput(array $source): array
{
    $old = [];
    foreach (['title', 'content', 'author', 'published_at'] as $key) {
        if (isset($source[$key]) && is_string($source[$key])) {
            $old[$key] = mb_substr($source[$key], 0, CONTENT_MAX);
        }
    }

    return $old;
}
