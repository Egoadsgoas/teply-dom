<?php
require_once __DIR__ . '/_boot.php';
require_once teply_dom_app_path('layout.php');

$user = require_admin();
$listings = read_json('listings');
$requests = read_json('requests');
$users = read_json('users');
$usersById = [];
foreach ($users as $item) {
    $usersById[$item['id']] = $item;
}

render_header('Модерация', 'admin');
?>
<section class="page-hero page-hero--compact">
    <div class="container">
        <span class="eyebrow">Админ-панель</span>
        <h1>Модерация объявлений и заявок</h1>
        <p>Одобряйте пользовательские объекты, отклоняйте некорректные публикации и меняйте статус заявок.</p>
    </div>
</section>

<section class="section">
    <div class="container admin-grid">
        <section class="panel">
            <h2>Объявления</h2>
            <div class="moderation-list" data-admin-list>
                <?php foreach ($listings as $listing): ?>
                    <article class="moderation-card" data-admin-card data-id="<?= h($listing['id']) ?>">
                        <img src="/<?= h($listing['images'][0] ?? 'assets/images/apartment-1.jpg') ?>" alt="<?= h($listing['title']) ?>">
                        <div>
                            <span class="status status--<?= h($listing['status']) ?>"><?= h($listing['status']) ?></span>
                            <h3><?= h($listing['title']) ?></h3>
                            <p><?= h(money_rub($listing['priceRub'])) ?> · <?= h($listing['district'] . ', ' . $listing['address']) ?></p>
                            <p class="muted">Автор: <?= h($usersById[$listing['ownerId']]['email'] ?? 'admin') ?></p>
                        </div>
                        <div class="moderation-card__actions">
                            <button class="button button--primary" type="button" data-admin-action="approve">Принять</button>
                            <button class="button button--ghost" type="button" data-admin-action="reject">Отклонить</button>
                            <button class="button button--danger" type="button" data-admin-action="delete">Удалить</button>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="panel">
            <h2>Заявки на просмотр</h2>
            <div class="request-list" data-admin-requests>
                <?php if (!$requests): ?>
                    <p class="muted">Заявок пока нет.</p>
                <?php endif; ?>
                <?php foreach ($requests as $request): ?>
                    <?php $reqListing = find_listing($request['listingId'] ?? ''); ?>
                    <article class="request-item" data-request-id="<?= h($request['id']) ?>">
                        <div>
                            <strong><?= h($reqListing['title'] ?? 'Объект') ?></strong>
                            <span><?= h($usersById[$request['userId']]['email'] ?? '') ?> · <?= h($request['visitDate'] ?? '') ?> · <?= h($request['status'] ?? '') ?></span>
                        </div>
                        <select data-request-status>
                            <?php foreach (['new' => 'Новая', 'confirmed' => 'Подтверждена', 'done' => 'Проведена', 'cancelled' => 'Отменена'] as $value => $label): ?>
                                <option value="<?= h($value) ?>" <?= ($request['status'] ?? '') === $value ? 'selected' : '' ?>><?= h($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
</section>
<script src="/assets/js/admin.js"></script>
<?php render_footer(); ?>
