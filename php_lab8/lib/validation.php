<?php

declare(strict_types=1);

require_once __DIR__ . '/functions.php';

const TITLE_MAX = 255;
const AUTHOR_MAX = 100;
const CONTENT_MAX = 10000;

/**
 * Серверна валідація даних статті (спільна для HTML-форм і API).
 *
 * Правила: значення мають бути рядками (масив, число, об'єкт → помилка), обрізаються пробіли,
 * видаляються керуючі символи, порожні значення й занадто довгі рядки відхиляються,
 * некоректний UTF-8 відхиляється, дата має бути у форматі рррр-мм-дд (за замовчуванням — сьогодні).
 *
 * @return array{errors: array<string,string>, data: array<string,string>}
 */
function validateArticleInput(array $input): array
{
    $errors = [];
    $data = [];

    $rules = [
        'title'   => TITLE_MAX,
        'content' => CONTENT_MAX,
        'author'  => AUTHOR_MAX,
    ];

    foreach ($rules as $field => $max) {
        $value = $input[$field] ?? null;

        if ($value === null) {
            $value = '';
        } elseif (!is_string($value)) {
            $errors[$field] = "Поле {$field} має бути рядком.";
            continue;
        }

        // Прибираємо керуючі символи (крім табуляції та переносу рядка); некоректний UTF-8 дає null
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', trim($value));
        if ($clean === null) {
            $errors[$field] = "Поле {$field} містить некоректні символи.";
            continue;
        }

        $clean = trim($clean);

        if ($clean === '') {
            $errors[$field] = "Поле {$field} є обов'язковим.";
        } elseif (mb_strlen($clean) > $max) {
            $errors[$field] = "Поле {$field} не може перевищувати {$max} символів.";
        } else {
            $data[$field] = $clean;
        }
    }

    $date = $input['published_at'] ?? null;
    if ($date === null || $date === '') {
        $data['published_at'] = date('Y-m-d');
    } elseif (!is_string($date)) {
        $errors['published_at'] = 'Поле published_at має бути рядком.';
    } elseif (!isValidDate(trim($date))) {
        $errors['published_at'] = 'Поле published_at має бути датою у форматі рррр-мм-дд.';
    } else {
        $data['published_at'] = trim($date);
    }

    return ['errors' => $errors, 'data' => $data];
}
