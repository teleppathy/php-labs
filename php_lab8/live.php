<?php

declare(strict_types=1);

require_once __DIR__ . '/lib/bootstrap.php';

$pageTitle = 'Блог — живий пошук (AJAX)';
require __DIR__ . '/partials/header.php';
?>
        <h1>Блог / CMS: живий пошук (AJAX + API)</h1>

        <p class="muted">
            Дані завантажуються через <code>fetch</code> з <code>api.php</code>; усі POST-запити
            надсилають CSRF-токен у заголовку <code>X-CSRF-Token</code>.
        </p>

        <div id="message"></div>

        <div class="toolbar">
            <input type="search" id="search" placeholder="Пошук за заголовком…" autocomplete="off"
                   maxlength="<?= TITLE_MAX ?>">
            <span class="counter" id="counter"></span>
        </div>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Заголовок</th>
                    <th>Автор</th>
                    <th>Дата</th>
                    <th>Дія</th>
                </tr>
            </thead>
            <tbody id="live-results"></tbody>
        </table>

        <h2 class="section-title">Опублікувати статтю (AJAX)</h2>
        <form id="add-form" class="form-box" novalidate>
            <label for="title">Заголовок</label>
            <input type="text" id="title" name="title" maxlength="<?= TITLE_MAX ?>">

            <label for="content">Текст</label>
            <textarea id="content" name="content" rows="4" maxlength="<?= CONTENT_MAX ?>"></textarea>

            <label for="author">Автор</label>
            <input type="text" id="author" name="author" maxlength="<?= AUTHOR_MAX ?>">

            <label for="published_at">Дата публікації (необов'язково)</label>
            <input type="date" id="published_at" name="published_at">

            <button type="submit" class="btn" id="submit-btn">Опублікувати</button>
        </form>
        <p class="muted">
            Браузерну перевірку вимкнено навмисно (<code>novalidate</code>): залиште поле порожнім —
            і сервер відповість <code>400</code>.
        </p>
<?php require __DIR__ . '/partials/footer.php'; ?>
