<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/bootstrap.php';

requirePost();   // GET-посилання нічого не видаляє (405)
requireCsrf();   // запит без дійсного токена → 403

$id = toPositiveInt($_POST['id'] ?? null);
if ($id === null) {
    flash('error', 'Некоректний id статті.');
    redirect('index.php');
}

if ((new ArticleRepository(db()))->delete($id) > 0) {
    FileCache::clear();
    flash('success', 'Статтю видалено.');
} else {
    flash('error', 'Статтю не знайдено.');
}

redirect('index.php');
