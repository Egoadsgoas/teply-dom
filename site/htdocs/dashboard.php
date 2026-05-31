<?php
require_once __DIR__ . '/_boot.php';
require_once teply_dom_app_path('layout.php');

$user = require_auth();
$userId = $user['id'];
$allListings = read_json('listings');
$myListings = array_values(array_filter($allListings, static fn(array $item): bool => ($item['ownerId'] ?? '') === $userId));
$favoriteIds = user_favorite_ids($userId);
$favorites = array_values(array_filter(approved_listings(), static fn(array $item): bool => in_array($item['id'] ?? '', $favoriteIds, true)));
$requests = array_values(array_filter(read_json('requests'), static fn(array $item): bool => ($item['userId'] ?? '') === $userId));

render_header('Личный кабинет', 'dashboard');
?>
<section class="page-hero page-hero--compact">
    <div class="container">
        <span class="eyebrow">Кабинет</span>
        <h1><?= h($user['name']) ?>, управляйте объявлениями</h1>
        <p>Создавайте объекты, отправляйте их на модерацию и отслеживайте заявки на просмотр.</p>
    </div>
</section>

<section class="section dashboard">
    <div class="container dashboard-grid">
        <aside class="panel panel--sticky">
            <h2>Новое объявление</h2>
            <form class="listing-form" data-listing-form>
                <label>Название <input name="title" required placeholder="2-комнатная квартира на Взлетке"></label>
                <div class="form-row">
                    <label>Сделка
                        <select name="dealType"><option>Продажа</option><option>Аренда</option></select>
                    </label>
                    <label>Тип
                        <select name="type"><option>Квартира</option><option>Дом</option><option>Комната</option><option>Апартаменты</option><option>Коммерческая</option></select>
                    </label>
                </div>
                <label>Цена, ₽ <input name="priceRub" inputmode="numeric" required placeholder="9500000"></label>
                <div class="form-row">
                    <label>Комнат <input name="rooms" type="number" min="1" max="12" required></label>
                    <label>Площадь <input name="area" type="number" step="0.1" min="10" required></label>
                </div>
                <div class="form-row">
                    <label>Этаж <input name="floor" type="number" min="1" required></label>
                    <label>Этажей <input name="totalFloors" type="number" min="1" required></label>
                </div>
                <label>Район <input name="district" required placeholder="Советский район"></label>
                <label>Адрес <input name="address" required placeholder="ул. Авиаторов, 41"></label>
                <label>Фото
                    <select name="image">
                        <option value="assets/images/apartment-1.jpg">Гостиная</option>
                        <option value="assets/images/apartment-2.jpg">Панорамная квартира</option>
                        <option value="assets/images/apartment-3.jpg">Студия</option>
                        <option value="assets/images/apartment-4.jpg">Кухня</option>
                        <option value="assets/images/house-1.jpg">Дом</option>
                        <option value="assets/images/house-2.jpg">Таунхаус</option>
                    </select>
                </label>
                <label>Описание <textarea name="description" rows="5" required placeholder="Опишите состояние, инфраструктуру и преимущества объекта"></textarea></label>
                <button class="button button--primary button--wide" type="submit">Отправить на модерацию</button>
            </form>
        </aside>

        <div class="dashboard-content">
            <section class="panel">
                <div class="section-head section-head--small">
                    <h2>Мои объявления</h2>
                    <span class="status-note">Публикация после проверки администратора</span>
                </div>
                <div class="owner-list" data-owner-list>
                    <?php if (!$myListings): ?>
                        <div class="empty-state" data-empty-owner>У вас пока нет объявлений.</div>
                    <?php endif; ?>
                    <?php foreach ($myListings as $item): ?>
                        <article class="owner-card" data-owner-card data-id="<?= h($item['id']) ?>"
                            data-title="<?= h($item['title']) ?>"
                            data-deal-type="<?= h($item['dealType']) ?>"
                            data-type="<?= h($item['type']) ?>"
                            data-price-rub="<?= h($item['priceRub']) ?>"
                            data-rooms="<?= h($item['rooms']) ?>"
                            data-area="<?= h($item['area']) ?>"
                            data-floor="<?= h($item['floor']) ?>"
                            data-total-floors="<?= h($item['totalFloors']) ?>"
                            data-district="<?= h($item['district']) ?>"
                            data-address="<?= h($item['address']) ?>"
                            data-image="<?= h($item['images'][0] ?? 'assets/images/apartment-1.jpg') ?>"
                            data-description="<?= h($item['description']) ?>">
                            <img src="/<?= h(($item['images'][0] ?? 'assets/images/apartment-1.jpg')) ?>" alt="<?= h($item['title']) ?>">
                            <div>
                                <span class="status status--<?= h($item['status']) ?>"><?= h($item['status']) ?></span>
                                <h3><?= h($item['title']) ?></h3>
                                <p><?= h(money_rub($item['priceRub'])) ?> · <?= h($item['district']) ?></p>
                                <?php if (!empty($item['moderationComment'])): ?>
                                    <p class="muted">Комментарий: <?= h($item['moderationComment']) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="owner-card__actions">
                                <button class="button button--ghost" type="button" data-edit-listing>Изменить</button>
                                <button class="button button--danger" type="button" data-delete-listing>Удалить</button>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="panel">
                <h2>Избранное</h2>
                <div class="mini-grid">
                    <?php if (!$favorites): ?>
                        <p class="muted">Пока пусто. Нажмите сердечко в каталоге.</p>
                    <?php endif; ?>
                    <?php foreach ($favorites as $listing): ?>
                        <?= listing_card($listing, true) ?>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="panel">
                <h2>Мои заявки на просмотр</h2>
                <div class="request-list" data-request-list>
                    <?php if (!$requests): ?>
                        <p class="muted">Заявок пока нет.</p>
                    <?php endif; ?>
                    <?php foreach ($requests as $request): ?>
                        <?php $reqListing = find_listing($request['listingId'] ?? ''); ?>
                        <article class="request-item" data-request-id="<?= h($request['id']) ?>">
                            <div>
                                <strong><?= h($reqListing['title'] ?? 'Объект') ?></strong>
                                <span><?= h($request['visitDate'] ?? '') ?> · <?= h($request['status'] ?? 'new') ?></span>
                            </div>
                            <button class="button button--ghost" type="button" data-delete-request>Удалить</button>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>
    </div>
</section>
<script src="/assets/js/catalog.js"></script>
<script src="/assets/js/dashboard.js"></script>
<?php render_footer(); ?>
