<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/bootstrap.php';

requirePost();
requireCsrf();

$id = toPositiveInt($_POST['id'] ?? null);
$repo = new ArticleRepository(db());

if ($id === null || $repo->find($id) === null) {
    flash('error', 'Статтю не знайдено.');
    redirect('index.php');
}

$repo->publish($id);
FileCache::clear();

flash('success', 'Статтю опубліковано: дату публікації оновлено.');
redirect('index.php');
