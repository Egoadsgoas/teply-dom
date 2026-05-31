<?php
declare(strict_types=1);

function render_header(string $title, string $active = ''): void
{
    $user = current_user();
    $nav = [
        '/' => ['Главная', 'home'],
        '/catalog.php' => ['Объекты', 'catalog'],
        '/dashboard.php' => ['Личный кабинет', 'dashboard'],
    ];
    if ($user && is_admin($user)) {
        $nav['/admin.php'] = ['Модерация', 'admin'];
    }
    ?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="<?= h(csrf_token()) ?>">
    <title><?= h($title) ?> · Теплый Дом</title>
    <link rel="stylesheet" href="/assets/css/styles.css">
</head>
<body>
<header class="site-header" data-header>
    <div class="container header-inner">
        <a class="brand" href="/" aria-label="Теплый Дом">
            <span class="brand-mark">ТД</span>
            <span>
                <strong>Теплый Дом</strong>
                <small>Недвижимость Красноярска</small>
            </span>
        </a>
        <button class="nav-toggle" type="button" aria-label="Открыть меню" data-nav-toggle>
            <span></span><span></span><span></span>
        </button>
        <nav class="main-nav" data-main-nav>
            <?php foreach ($nav as $url => [$label, $key]): ?>
                <a class="<?= $active === $key ? 'is-active' : '' ?>" href="<?= h($url) ?>"><?= h($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="header-actions">
            <?php if ($user): ?>
                <span class="user-chip"><?= h($user['name'] ?? $user['email'] ?? 'Пользователь') ?></span>
                <a class="button button--ghost" href="/logout.php">Выйти</a>
            <?php else: ?>
                <a class="button button--ghost" href="/auth.php">Войти</a>
                <a class="button button--primary" href="/auth.php#register">Разместить объект</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<main>
    <?php
}

function render_footer(): void
{
    ?>
</main>
<button class="scroll-top" type="button" aria-label="Наверх" data-scroll-top>↑</button>
<footer class="site-footer">
    <div class="container footer-grid">
        <div>
            <a class="brand brand--footer" href="/">
                <span class="brand-mark">ТД</span>
                <span>
                    <strong>Теплый Дом</strong>
                    <small>Учебный проект агентства недвижимости</small>
                </span>
            </a>
            <p>Каталог объектов, заявки на просмотр, личный кабинет и модерация объявлений на PHP + JSON.</p>
        </div>
        <div>
            <h3>Контакты</h3>
            <p>Красноярск, ул. Карла Маркса, 95</p>
            <p>hello@teply-dom.local</p>
        </div>
        <div>
            <h3>Навигация</h3>
            <a href="/catalog.php">Каталог</a>
            <a href="/dashboard.php">Личный кабинет</a>
            <a href="/auth.php">Авторизация</a>
        </div>
    </div>
</footer>
<div class="toast" data-toast role="status" aria-live="polite"></div>
<script src="/assets/js/main.js"></script>
</body>
</html>
    <?php
}
