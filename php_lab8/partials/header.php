<?php
/** Спільна шапка сторінки. Очікує змінну $pageTitle. */
$flash = takeFlash();
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= e(csrfToken()) ?>">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="container">
        <nav class="nav">
            <a href="index.php">Список статей</a>
            <a href="live.php">Живий пошук (AJAX)</a>
        </nav>

        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>">
                <?= e((string) $flash['text']) ?>
            </div>
        <?php endif; ?>
