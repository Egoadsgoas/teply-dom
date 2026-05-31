<?php
require_once __DIR__ . '/_boot.php';
require_once teply_dom_app_path('layout.php');

$favoriteIds = user_favorite_ids();
$listings = array_slice(approved_listings(), 0, 6);

render_header('Главная', 'home');
?>
<section class="hero">
    <div class="hero__media">
        <img src="/assets/images/hero.jpg" alt="Современная гостиная в квартире">
    </div>
    <div class="hero__overlay"></div>
    <div class="container hero__content">
        <span class="location-pill">Красноярск</span>
        <h1>Теплый Дом помогает найти жилье без лишней суеты</h1>
        <p>Квартиры, дома и аренда по Красноярску: понятные карточки, заявки на просмотр и модерация объявлений.</p>
        <form class="hero-search" action="/catalog.php" method="get">
            <label class="sr-only" for="hero-q">Поиск</label>
            <input id="hero-q" name="q" type="search" placeholder="Например: 2-комнатная на Взлетке">
            <button class="button button--primary" type="submit">Найти</button>
        </form>
        <div class="quick-tags" aria-label="Популярные запросы">
            <a href="/catalog.php?dealType=Продажа">Купить квартиру</a>
            <a href="/catalog.php?dealType=Аренда">Снять жилье</a>
            <a href="/catalog.php?type=Дом">Купить дом</a>
            <a href="/catalog.php?district=Советский район">Взлётка</a>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <span class="eyebrow">Могут подойти</span>
                <h2>Проверенные объекты</h2>
            </div>
            <a class="button button--ghost" href="/catalog.php">Все объекты</a>
        </div>
        <div class="listing-grid">
            <?php foreach ($listings as $listing): ?>
                <?= listing_card($listing, in_array($listing['id'], $favoriteIds, true)) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section--split">
    <div class="container split">
        <div class="split__text">
            <span class="eyebrow">О нас</span>
            <h2>Локальное агентство для рынка Красноярска</h2>
            <p>Сайт показывает полный сценарий учебного проекта: клиент выбирает объект, отправляет заявку, пользователь размещает свое объявление, а администратор проверяет его перед публикацией.</p>
            <div class="stats">
                <div><strong>6+</strong><span>стартовых объектов</span></div>
                <div><strong>4</strong><span>JSON-хранилища</span></div>
                <div><strong>2</strong><span>AJAX-сценария</span></div>
            </div>
        </div>
        <div class="process-card">
            <span class="step-count">(01/04)</span>
            <h3>Нужно разместить объект?</h3>
            <ol>
                <li>Зарегистрируйтесь по почте.</li>
                <li>Заполните карточку объекта в кабинете.</li>
                <li>Дождитесь модерации администратора.</li>
                <li>После одобрения объект появится в каталоге.</li>
            </ol>
            <a class="button button--primary" href="/dashboard.php">Разместить объявление</a>
        </div>
    </div>
</section>

<section class="cta-band">
    <div class="container cta-band__inner">
        <div>
            <h2>Запишитесь на просмотр сегодня</h2>
            <p>Выберите объект в каталоге и отправьте заявку из карточки. Все заявки сохраняются в JSON и видны в кабинете.</p>
        </div>
        <a class="button button--light" href="/catalog.php">Открыть каталог</a>
    </div>
</section>
<script src="/assets/js/catalog.js"></script>
<?php render_footer(); ?>
