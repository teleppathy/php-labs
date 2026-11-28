<?php

declare(strict_types=1);

/**
 * API блогу (варіант 3) — підсумковий застосунок, практична робота №8.
 *
 * Контракт (докладно — у API.md):
 *   GET  api.php?resource=csrf                           -> 200, {"csrf_token": "..."} (+ cookie сесії)
 *   GET  api.php?resource=articles[&author=..][&q=..]    -> 200, список (із author_articles_count)
 *   GET  api.php?resource=articles&recent=N              -> 200, останні N статей (кеш 60 с)
 *   GET  api.php?resource=articles&id=N                  -> 200 | 400 | 404
 *   POST api.php?resource=articles                       -> 201 | 400 | 403
 *   POST api.php?resource=articles&action=publish&id=N   -> 200 | 400 | 403 | 404
 *   інший метод -> 405; невідомий ресурс -> 404.
 *
 * Усі POST-запити вимагають CSRF-токен (заголовок X-CSRF-Token або поле csrf_token), інакше 403.
 * Формат: {"success": true, "data": ...} або {"success": false, "error": "..."}.
 */

define('API_REQUEST', true);

require_once __DIR__ . '/lib/bootstrap.php';
require_once __DIR__ . '/lib/response.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

const CACHE_TTL = 60; // секунд

$repo = new ArticleRepository(db());

/* ---------- Обробники ---------- */

function requireApiCsrf(array $input): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($input['csrf_token'] ?? null);

    if (!csrfTokenIsValid($token)) {
        error_log('[csrf] API: відхилено запит без дійсного токена: ' . ($_SERVER['REQUEST_URI'] ?? ''));
        sendError(403, 'Недійсний або відсутній CSRF-токен.');
    }
}

function listArticles(ArticleRepository $repo): void
{
    $author = stringParam($_GET, 'author') ?? '';
    $query = stringParam($_GET, 'q') ?? '';

    if (mb_strlen($author) > AUTHOR_MAX) {
        sendError(400, 'Параметр author не може перевищувати ' . AUTHOR_MAX . ' символів.');
    }
    if (mb_strlen($query) > TITLE_MAX) {
        sendError(400, 'Параметр q не може перевищувати ' . TITLE_MAX . ' символів.');
    }

    $rows = $repo->search($author, $query);
    $counts = $repo->authorCounts(); // один запит GROUP BY замість запиту на кожен рядок

    foreach ($rows as &$row) {
        $row['author_articles_count'] = (int) ($counts[$row['author']] ?? 0);
    }
    unset($row);

    sendSuccess(200, $rows);
}

function recentArticles(ArticleRepository $repo, string $limitParam): void
{
    if (!ctype_digit($limitParam) || (int) $limitParam < 1 || (int) $limitParam > 50) {
        sendError(400, 'Параметр recent має бути цілим числом від 1 до 50.');
    }

    $limit = (int) $limitParam;
    $key = "recent_{$limit}";

    $rows = FileCache::get($key, CACHE_TTL);
    if ($rows === null) {
        $rows = $repo->listRecent($limit);
        FileCache::set($key, $rows);
    }

    sendSuccess(200, $rows);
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
    $result = validateArticleInput($input);
    if ($result['errors']) {
        sendError(400, implode(' ', $result['errors']));
    }

    $d = $result['data'];
    $id = $repo->create($d['title'], $d['content'], $d['author'], $d['published_at']);
    FileCache::clear();

    sendSuccess(201, $repo->find($id));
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
    FileCache::clear();

    sendSuccess(200, $repo->find($id));
}

/* ---------- Маршрутизація ---------- */

$method = $_SERVER['REQUEST_METHOD'];
$resource = $_GET['resource'] ?? null;

if ($resource === 'csrf') {
    if ($method !== 'GET') {
        header('Allow: GET');
        sendError(405, "Метод {$method} не підтримується для ресурсу csrf.");
    }
    sendSuccess(200, ['csrf_token' => csrfToken()]);
}

if ($resource !== 'articles') {
    sendError(404, 'Невідомий ресурс. Доступні ресурси: articles, csrf.');
}

if (!in_array($method, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    sendError(405, "Метод {$method} не підтримується для ресурсу articles.");
}

if ($method === 'GET') {
    $id = parseId($_GET['id'] ?? null);
    if ($id !== null) {
        getArticle($repo, $id);
    }

    $recent = stringParam($_GET, 'recent');
    if ($recent !== null) {
        recentArticles($repo, $recent);
    }

    listArticles($repo);
}

// POST: спочатку CSRF-перевірка, потім усе інше
$input = readInput();
requireApiCsrf($input);

$action = $_GET['action'] ?? ($input['action'] ?? null);

if ($action === null || $action === '') {
    createArticle($repo, $input);
} elseif ($action === 'publish') {
    publishArticle($repo, parseId($_GET['id'] ?? ($input['id'] ?? null)));
} else {
    sendError(400, 'Невідома дія action. Підтримується: publish.');
}
