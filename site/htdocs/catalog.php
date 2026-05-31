<?php
require_once __DIR__ . '/_boot.php';
require_once teply_dom_app_path('layout.php');

$filters = [
    'q' => clean_text($_GET['q'] ?? '', 80),
    'dealType' => clean_text($_GET['dealType'] ?? '', 40),
    'type' => clean_text($_GET['type'] ?? '', 40),
    'district' => clean_text($_GET['district'] ?? '', 80),
    'maxPrice' => (int)preg_replace('/\D+/', '', (string)($_GET['maxPrice'] ?? 0)),
];

$listings = approved_listings();
$listings = array_values(array_filter($listings, static function (array $listing) use ($filters): bool {
    $haystack = utf_lower(($listing['title'] ?? '') . ' ' . ($listing['district'] ?? '') . ' ' . ($listing['address'] ?? ''));
    if ($filters['q'] !== '' && !str_contains($haystack, utf_lower($filters['q']))) {
        return false;
    }
    if ($filters['dealType'] !== '' && ($listing['dealType'] ?? '') !== $filters['dealType']) {
        return false;
    }
    if ($filters['type'] !== '' && ($listing['type'] ?? '') !== $filters['type']) {
        return false;
    }
    if ($filters['district'] !== '' && ($listing['district'] ?? '') !== $filters['district']) {
        return false;
    }
    if ($filters['maxPrice'] > 0 && (int)($listing['priceRub'] ?? 0) > $filters['maxPrice']) {
        return false;
    }
    return true;
}));

$favoriteIds = user_favorite_ids();
$districts = array_values(array_unique(array_map(static fn(array $item): string => $item['district'] ?? '', approved_listings())));
sort($districts);

render_header('Каталог объектов', 'catalog');
?>
<section class="page-hero page-hero--compact">
    <div class="container">
        <span class="eyebrow">Каталог</span>
        <h1>Недвижимость Красноярска</h1>
        <p>Фильтруйте объекты по сделке, типу, району и бюджету. Все цены указаны в рублях.</p>
    </div>
</section>

<section class="section section--catalog">
    <div class="container catalog-layout">
        <aside class="filters-panel">
            <form method="get" data-filter-form>
                <label>
                    Поиск
                    <input name="q" type="search" value="<?= h($filters['q']) ?>" placeholder="Адрес, район, название">
                </label>
                <label>
                    Сделка
                    <select name="dealType">
                        <option value="">Любая</option>
                        <option value="Продажа" <?= $filters['dealType'] === 'Продажа' ? 'selected' : '' ?>>Продажа</option>
                        <option value="Аренда" <?= $filters['dealType'] === 'Аренда' ? 'selected' : '' ?>>Аренда</option>
                    </select>
                </label>
                <label>
                    Тип
                    <select name="type">
                        <option value="">Любой</option>
                        <?php foreach (['Квартира', 'Дом', 'Комната', 'Апартаменты', 'Коммерческая'] as $type): ?>
                            <option value="<?= h($type) ?>" <?= $filters['type'] === $type ? 'selected' : '' ?>><?= h($type) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Район
                    <select name="district">
                        <option value="">Любой</option>
                        <?php foreach ($districts as $district): ?>
                            <option value="<?= h($district) ?>" <?= $filters['district'] === $district ? 'selected' : '' ?>><?= h($district) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    Цена до, ₽
                    <input name="maxPrice" inputmode="numeric" value="<?= $filters['maxPrice'] ?: '' ?>" placeholder="12000000">
                </label>
                <button class="button button--primary button--wide" type="submit">Показать</button>
                <a class="button button--ghost button--wide" href="/catalog.php">Сбросить</a>
            </form>
        </aside>

        <div>
            <div class="catalog-toolbar">
                <h2><?= count($listings) ?> <?= count($listings) === 1 ? 'объект' : 'объектов' ?></h2>
                <div class="view-switch" role="group" aria-label="Вид каталога">
                    <button class="is-active" type="button" data-view="grid">▦</button>
                    <button type="button" data-view="list">☰</button>
                </div>
            </div>
            <?php if (!$listings): ?>
                <div class="empty-state">По этим фильтрам объектов пока нет. Попробуйте изменить район или бюджет.</div>
            <?php else: ?>
                <div class="listing-grid" data-listing-grid>
                    <?php foreach ($listings as $listing): ?>
                        <?= listing_card($listing, in_array($listing['id'], $favoriteIds, true)) ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<script src="/assets/js/catalog.js"></script>
<?php render_footer(); ?>
