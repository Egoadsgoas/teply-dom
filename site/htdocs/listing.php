<?php
require_once __DIR__ . '/_boot.php';
require_once teply_dom_app_path('layout.php');

$id = clean_text($_GET['id'] ?? '', 80);
$listing = find_listing($id);
$user = current_user();
$canView = $listing && (($listing['status'] ?? '') === 'approved' || ($user && (($listing['ownerId'] ?? '') === ($user['id'] ?? '') || is_admin($user))));

if (!$canView) {
    http_response_code(404);
    render_header('Объект не найден', 'catalog');
    echo '<section class="section"><div class="container"><div class="empty-state">Объект не найден или ожидает модерации.</div></div></section>';
    render_footer();
    exit;
}

$images = $listing['images'] ?? [];
$favoriteIds = user_favorite_ids();
$isFavorite = in_array($listing['id'], $favoriteIds, true);

render_header($listing['title'], 'catalog');
?>
<section class="section listing-detail">
    <div class="container detail-layout">
        <div class="detail-main">
            <div class="breadcrumbs"><a href="/catalog.php">Каталог</a> / <?= h($listing['district']) ?></div>
            <h1><?= h($listing['title']) ?></h1>
            <p class="detail-address"><?= h($listing['district'] . ', ' . $listing['address']) ?></p>
            <div class="gallery" data-gallery>
                <img class="gallery__main" src="/<?= h($images[0] ?? 'assets/images/apartment-1.jpg') ?>" alt="<?= h($listing['title']) ?>" data-gallery-main>
                <div class="gallery__thumbs">
                    <?php foreach (array_unique(array_merge($images, ['assets/images/apartment-2.jpg', 'assets/images/apartment-3.jpg'])) as $image): ?>
                        <button type="button" data-gallery-thumb="/<?= h($image) ?>">
                            <img src="/<?= h($image) ?>" alt="Фото объекта">
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="features">
                <div><span>Общая площадь</span><strong><?= h($listing['area']) ?> м²</strong></div>
                <div><span>Комнат</span><strong><?= h($listing['rooms']) ?></strong></div>
                <div><span>Этаж</span><strong><?= h($listing['floor']) ?> из <?= h($listing['totalFloors']) ?></strong></div>
                <div><span>Сделка</span><strong><?= h($listing['dealType']) ?></strong></div>
            </div>
            <h2>Описание</h2>
            <p class="detail-description"><?= nl2br(h($listing['description'])) ?></p>
        </div>
        <aside class="deal-card">
            <div class="deal-card__price"><?= h(money_rub($listing['priceRub'])) ?></div>
            <button class="button button--ghost button--wide favorite-toggle <?= $isFavorite ? 'is-active' : '' ?>" type="button" data-listing-id="<?= h($listing['id']) ?>">
                <?= $isFavorite ? 'В избранном' : 'Добавить в избранное' ?>
            </button>
            <?php if ($user): ?>
                <form class="request-form" data-request-form>
                    <input type="hidden" name="listingId" value="<?= h($listing['id']) ?>">
                    <label>
                        Дата просмотра
                        <input name="visitDate" type="date" required>
                    </label>
                    <label>
                        Комментарий
                        <textarea name="message" rows="4" placeholder="Удобное время, вопросы по объекту"></textarea>
                    </label>
                    <button class="button button--primary button--wide" type="submit">Записаться на просмотр</button>
                </form>
            <?php else: ?>
                <p class="muted">Войдите, чтобы добавить объект в избранное или оставить заявку.</p>
                <a class="button button--primary button--wide" href="/auth.php">Войти</a>
            <?php endif; ?>
        </aside>
    </div>
</section>
<script src="/assets/js/catalog.js"></script>
<script src="/assets/js/listing.js"></script>
<?php render_footer(); ?>
