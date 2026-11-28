<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/bootstrap.php';

requirePost();
requireCsrf();

$result = validateArticleInput($_POST);

if ($result['errors']) {
    $_SESSION['old'] = oldInput($_POST);
    flash('error', implode(' ', $result['errors']));
    redirect('index.php');
}

$d = $result['data'];
(new ArticleRepository(db()))->create($d['title'], $d['content'], $d['author'], $d['published_at']);
FileCache::clear(); // дані змінилися — кеш останніх статей недійсний

flash('success', 'Статтю додано.');
redirect('index.php');
