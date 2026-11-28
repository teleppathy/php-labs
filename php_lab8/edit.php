<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/bootstrap.php';

$repo = new ArticleRepository(db());

// Збереження змін (UPDATE)
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    requireCsrf();

    $id = toPositiveInt($_POST['id'] ?? null);
    if ($id === null || $repo->find($id) === null) {
        flash('error', 'Статтю не знайдено.');
        redirect('index.php');
    }

    $result = validateArticleInput($_POST);
    if ($result['errors']) {
        $_SESSION['old'] = oldInput($_POST);
        flash('error', implode(' ', $result['errors']));
        redirect('edit.php?id=' . $id);
    }

    $d = $result['data'];
    $repo->update($id, $d['title'], $d['content'], $d['author'], $d['published_at']);
    FileCache::clear();

    flash('success', 'Статтю оновлено.');
    redirect('index.php');
}

// Показ форми з поточними значеннями
$id = toPositiveInt($_GET['id'] ?? null);
$article = $id === null ? null : $repo->find($id);

if ($article === null) {
    flash('error', 'Статтю не знайдено.');
    redirect('index.php');
}

// Якщо попередня спроба збереження не пройшла валідацію — показуємо введені значення
$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);
$old = is_array($old) ? $old : [];
$value = static fn(string $key): string
    => is_string($old[$key] ?? null) ? $old[$key] : (string) $article[$key];

$pageTitle = 'Редагування статті';
require __DIR__ . '/partials/header.php';
?>
        <h1>Редагування статті №<?= (int) $article['id'] ?></h1>

        <form method="post" action="edit.php" class="form-box">
            <?= csrfField() ?>
            <input type="hidden" name="id" value="<?= (int) $article['id'] ?>">

            <label for="title">Заголовок</label>
            <input type="text" id="title" name="title" maxlength="<?= TITLE_MAX ?>"
                   value="<?= e($value('title')) ?>" required>

            <label for="content">Текст</label>
            <textarea id="content" name="content" rows="6" maxlength="<?= CONTENT_MAX ?>" required><?= e($value('content')) ?></textarea>

            <label for="author">Автор</label>
            <input type="text" id="author" name="author" maxlength="<?= AUTHOR_MAX ?>"
                   value="<?= e($value('author')) ?>" required>

            <label for="published_at">Дата публікації</label>
            <input type="date" id="published_at" name="published_at"
                   value="<?= e($value('published_at')) ?>" required>

            <button type="submit" class="btn">Зберегти</button>
            <a href="index.php" class="btn btn-light">Скасувати</a>
        </form>
<?php require __DIR__ . '/partials/footer.php'; ?>
