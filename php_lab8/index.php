<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/bootstrap.php';

$repo = new ArticleRepository(db());

// Фільтр за автором (GET): тільки рядок розумної довжини, значення йде в підготовлений запит
$filterError = null;
$author = $_GET['author'] ?? '';
if (!is_string($author) || mb_strlen($author) > AUTHOR_MAX) {
    $filterError = 'Некоректний параметр author.';
    $author = '';
}
$author = trim($author);

$articles = $repo->search($author);
$total = count($articles);
$articles = array_slice($articles, 0, 100); // сторінка не повинна «вмирати» на великих таблицях
$authors = $repo->authors();

// Введені раніше значення (якщо форма додавання не пройшла серверну валідацію)
$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);
$old = is_array($old) ? $old : [];
$oldValue = static fn(string $key, string $default = ''): string
    => is_string($old[$key] ?? null) ? $old[$key] : $default;

$pageTitle = 'Блог — список статей';
require __DIR__ . '/partials/header.php';
?>
        <h1>Блог / CMS: список статей</h1>

        <?php if ($filterError): ?>
            <div class="alert alert-error"><?= e($filterError) ?></div>
        <?php endif; ?>

        <!-- Фільтр за автором (GET + підготовлений запит) -->
        <form method="get" action="index.php" class="form-inline">
            <select name="author">
                <option value="">Усі автори</option>
                <?php foreach ($authors as $name): ?>
                    <option value="<?= e((string) $name) ?>" <?= $name === $author ? 'selected' : '' ?>>
                        <?= e((string) $name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn">Фільтрувати</button>
            <?php if ($author !== ''): ?>
                <a href="index.php" class="btn btn-light">Скинути</a>
            <?php endif; ?>
        </form>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Стаття</th>
                    <th>Автор</th>
                    <th>Дата</th>
                    <th>Дії</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($articles as $article): ?>
                    <tr>
                        <td><?= (int) $article['id'] ?></td>
                        <td>
                            <strong><?= e($article['title']) ?></strong><br>
                            <span class="muted"><?= e(truncateText($article['content'], 80)) ?></span>
                        </td>
                        <td><?= e($article['author']) ?></td>
                        <td><?= e(formatDate($article['published_at'])) ?></td>
                        <td class="actions">
                            <a href="edit.php?id=<?= (int) $article['id'] ?>" class="btn btn-light btn-sm">Редагувати</a>

                            <!-- Доменна дія publish: POST + CSRF-токен -->
                            <form method="post" action="publish.php" class="inline-form">
                                <?= csrfField() ?>
                                <input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
                                <button type="submit" class="btn btn-light btn-sm">Опублікувати</button>
                            </form>

                            <!-- Видалення: POST + CSRF-токен + підтвердження (data-confirm обробляє script.js) -->
                            <form method="post" action="delete.php" class="inline-form"
                                  data-confirm="<?= e('Видалити статтю «' . $article['title'] . '»?') ?>">
                                <?= csrfField() ?>
                                <input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
                                <button type="submit" class="btn btn-danger btn-sm">Видалити</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$articles): ?>
                    <tr><td colspan="5">Статей не знайдено.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <h2 class="section-title">Додати статтю</h2>
        <form method="post" action="add.php" class="form-box">
            <?= csrfField() ?>

            <label for="title">Заголовок</label>
            <input type="text" id="title" name="title" maxlength="<?= TITLE_MAX ?>"
                   value="<?= e($oldValue('title')) ?>" required>

            <label for="content">Текст</label>
            <textarea id="content" name="content" rows="4" maxlength="<?= CONTENT_MAX ?>" required><?= e($oldValue('content')) ?></textarea>

            <label for="author">Автор</label>
            <input type="text" id="author" name="author" maxlength="<?= AUTHOR_MAX ?>"
                   value="<?= e($oldValue('author')) ?>" required>

            <label for="published_at">Дата публікації</label>
            <input type="date" id="published_at" name="published_at"
                   value="<?= e($oldValue('published_at', date('Y-m-d'))) ?>" required>

            <button type="submit" class="btn">Додати</button>
        </form>

        <section class="summary">
            <h2>Підсумок</h2>
            <p>Статей у вибірці: <strong><?= $total ?></strong><?= $total > count($articles) ? ' (показано перші ' . count($articles) . ')' : '' ?></p>
            <p>Кількість авторів: <strong><?= count($authors) ?></strong></p>
        </section>
<?php require __DIR__ . '/partials/footer.php'; ?>
