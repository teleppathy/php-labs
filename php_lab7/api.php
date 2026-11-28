<?php

declare(strict_types=1);

/**
 * API блогу (варіант 3) — єдина точка входу. Практична робота №7: профілювання й оптимізація.
 *
 * Маршрути з практикуму №6 (без змін):
 *   GET  api.php?resource=articles&id=N                      -> одна стаття | 404
 *   POST api.php?resource=articles                           -> створення, 201 | 400
 *   POST api.php?resource=articles&action=publish&id=N       -> published_at = NOW(), 200 | 400 | 404
 *
 * Маршрути, що досліджуються в практикумі №7:
 *   GET  api.php?resource=articles[&mode=slow|fast]          -> список із author_articles_count
 *        mode=slow — проблема N+1 (1 + N запитів); mode=fast (за замовчуванням) — GROUP BY (2 запити)
 *   GET  api.php?resource=articles&recent=N[&mode=...]       -> listRecent(N); при mode=fast кешується (TTL 60 с)
 *   GET  api.php?resource=articles&author=Ім'я               -> findByAuthor() (використовує індекс)
 *
 * Додатково:  &profile=1  — додає в JSON блок meta (час, пам'ять, кількість SQL-запитів, стан кешу).
 * Кеш скидається при створенні/публікації статті (явна інвалідація) та застаріває за TTL.
 */

// API віддає лише JSON: помилки PHP не виводимо в тіло відповіді, а пишемо в лог
ini_set('display_errors', '0');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/lib/profiler.php';
Profiler::start();

require_once __DIR__ . '/lib/response.php';
require_once __DIR__ . '/lib/functions.php';
require_once __DIR__ . '/lib/cache.php';
require_once __DIR__ . '/classes/ArticleRepository.php';

const CACHE_TTL = 60; // секунд

$pdo = require_once __DIR__ . '/db.php';
$repo = new ArticleRepository($pdo);

/* ---------- Допоміжні ---------- */

function currentMode(): string
{
    $mode = stringParam($_GET, 'mode') ?? 'fast';
    if (!in_array($mode, ['slow', 'fast'], true)) {
        sendError(400, 'Параметр mode має бути slow або fast.');
    }

    return $mode;
}

/* ---------- Обробники ---------- */

function listArticles(ArticleRepository $repo, string $mode): void
{
    $rows = $mode === 'slow'
        ? $repo->findAllWithAuthorCountSlow()
        : $repo->findAllWithAuthorCountFast();

    sendSuccess(200, $rows, ['mode' => $mode, 'rows' => count($rows)]);
}

function listByAuthor(ArticleRepository $repo, string $author): void
{
    $rows = $repo->findByAuthor($author);
    sendSuccess(200, $rows, ['rows' => count($rows)]);
}

function recentArticles(ArticleRepository $repo, int $limit, string $mode): void
{
    $key = "recent_{$limit}";

    if ($mode === 'fast') {
        $cached = FileCache::get($key, CACHE_TTL);
        if ($cached !== null) {
            sendSuccess(200, $cached, ['mode' => $mode, 'cache' => 'hit', 'rows' => count($cached)]);
        }
    }

    $rows = $repo->listRecent($limit);

    if ($mode === 'fast') {
        FileCache::set($key, $rows);
    }

    sendSuccess(200, $rows, [
        'mode'  => $mode,
        'cache' => $mode === 'fast' ? 'miss' : 'off',
        'rows'  => count($rows),
    ]);
}

function getArticle(ArticleRepository $repo, int $id): void
{
    $article = $repo->find($id);
    if ($article === null) {
        sendError(404, "Статтю з id={$id} не знайдено.");
    }
    sendSuccess(200, $article);
}

function createArticle(ArticleRepository $repo, array $input): void
{
    // Значення мають бути рядками: масив (title[]=...) або число дадуть 400, а не "Array" у БД
    $title = stringParam($input, 'title') ?? '';
    $content = stringParam($input, 'content') ?? '';
    $author = stringParam($input, 'author') ?? '';
    $publishedAt = stringParam($input, 'published_at') ?? '';

    $missing = [];
    foreach (['title' => $title, 'content' => $content, 'author' => $author] as $field => $value) {
        if ($value === '') {
            $missing[] = $field;
        }
    }
    if ($missing) {
        sendError(400, 'Відсутні обов\'язкові поля: ' . implode(', ', $missing) . '.');
    }
    if (mb_strlen($title) > 255) {
        sendError(400, 'Поле title не може перевищувати 255 символів.');
    }
    if (mb_strlen($author) > 100) {
        sendError(400, 'Поле author не може перевищувати 100 символів.');
    }
    if ($publishedAt === '') {
        $publishedAt = date('Y-m-d');
    } elseif (!isValidDate($publishedAt)) {
        sendError(400, 'Поле published_at має бути датою у форматі рррр-мм-дд.');
    }

    $id = $repo->create($title, $content, $author, $publishedAt);
    $cleared = FileCache::clear(); // дані змінилися — кеш статей більше недійсний

    sendSuccess(201, $repo->find($id), ['cache_cleared_files' => $cleared]);
}

function publishArticle(ArticleRepository $repo, ?int $id): void
{
    if ($id === null) {
        sendError(400, 'Для дії publish потрібен параметр id.');
    }
    if ($repo->find($id) === null) {
        sendError(404, "Статтю з id={$id} не знайдено.");
    }

    $repo->publish($id);
    $cleared = FileCache::clear();

    sendSuccess(200, $repo->find($id), ['cache_cleared_files' => $cleared]);
}

/* ---------- Маршрутизація ---------- */

$method = $_SERVER['REQUEST_METHOD'];
$resource = $_GET['resource'] ?? null;

if ($resource !== 'articles') {
    sendError(404, 'Невідомий ресурс. Доступний ресурс: articles.');
}

if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    sendError(405, "Метод {$method} не підтримується для ресурсу articles.");
}

try {
    if ($method === 'GET') {
        $id = parseId($_GET['id'] ?? null);

        if ($id !== null) {
            getArticle($repo, $id);
        }

        if (isset($_GET['recent'])) {
            $limit = stringParam($_GET, 'recent') ?? '';
            if (!ctype_digit($limit) || (int) $limit < 1 || (int) $limit > 50) {
                sendError(400, 'Параметр recent має бути цілим числом від 1 до 50.');
            }
            recentArticles($repo, (int) $limit, currentMode());
        }

        $author = stringParam($_GET, 'author');
        if ($author !== null && $author !== '') {
            listByAuthor($repo, $author);
        }

        listArticles($repo, currentMode());
    }

    // POST
    $input = readInput();
    $action = $_GET['action'] ?? ($input['action'] ?? null);

    if ($action === null || $action === '') {
        createArticle($repo, $input);
    } elseif ($action === 'publish') {
        publishArticle($repo, parseId($_GET['id'] ?? ($input['id'] ?? null)));
    } else {
        sendError(400, 'Невідома дія action. Підтримується: publish.');
    }
} catch (PDOException $e) {
    sendError(500, 'Помилка бази даних.');
}
