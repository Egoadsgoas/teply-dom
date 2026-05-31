<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

date_default_timezone_set('Asia/Krasnoyarsk');

define('APP_ROOT', dirname(__DIR__));
define('DATA_DIR', APP_ROOT . DIRECTORY_SEPARATOR . 'data');
define('PUBLIC_ROOT', APP_ROOT . DIRECTORY_SEPARATOR . 'htdocs');

function data_file(string $name): string
{
    return DATA_DIR . DIRECTORY_SEPARATOR . $name . '.json';
}

function now_iso(): string
{
    return date('c');
}

function make_id(string $prefix): string
{
    return $prefix . '_' . bin2hex(random_bytes(8));
}

function h(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function utf_lower(string $value): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($value, 'UTF-8') : strtolower($value);
}

function utf_len(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function utf_slice(string $value, int $start, int $length): string
{
    return function_exists('mb_substr') ? mb_substr($value, $start, $length, 'UTF-8') : substr($value, $start, $length);
}

function money_rub(int|float|string $value): string
{
    return number_format((float)$value, 0, ',', ' ') . ' ₽';
}

function read_json(string $name): array
{
    $path = data_file($name);
    if (!file_exists($path)) {
        return [];
    }

    $raw = file_get_contents($path);
    if ($raw === false || trim($raw) === '') {
        return [];
    }

    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function write_json(string $name, array $data): void
{
    $path = data_file($name);
    $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($encoded === false) {
        throw new RuntimeException('Не удалось сериализовать данные.');
    }

    file_put_contents($path, $encoded . PHP_EOL, LOCK_EX);
}

function update_json(string $name, callable $callback): mixed
{
    $path = data_file($name);
    $handle = fopen($path, 'c+');
    if (!$handle) {
        throw new RuntimeException('Не удалось открыть хранилище.');
    }

    try {
        if (!flock($handle, LOCK_EX)) {
            throw new RuntimeException('Не удалось заблокировать хранилище.');
        }

        rewind($handle);
        $raw = stream_get_contents($handle);
        $data = [];
        if ($raw !== false && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            $data = is_array($decoded) ? $decoded : [];
        }

        $result = $callback($data);

        rewind($handle);
        ftruncate($handle, 0);
        $encoded = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded === false) {
            throw new RuntimeException('Не удалось сохранить JSON.');
        }
        fwrite($handle, $encoded . PHP_EOL);
        fflush($handle);
        flock($handle, LOCK_UN);

        return $result;
    } finally {
        fclose($handle);
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }

    return $_SESSION['csrf'];
}

function validate_csrf(?string $token): void
{
    if (!$token || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        json_response(['ok' => false, 'error' => 'Сессия устарела. Обновите страницу.'], 419);
    }
}

function json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function request_payload(): array
{
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_contains($contentType, 'application/json')) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw ?: '', true);
        return is_array($decoded) ? $decoded : [];
    }

    return $_POST;
}

function clean_text(mixed $value, int $max = 255): string
{
    $value = trim((string)$value);
    $value = preg_replace('/\s+/u', ' ', $value) ?? '';
    return utf_slice($value, 0, $max);
}

function clean_multiline(mixed $value, int $max = 1600): string
{
    $value = trim((string)$value);
    $value = preg_replace("/[ \t]+/u", ' ', $value) ?? '';
    return utf_slice($value, 0, $max);
}

function current_user(): ?array
{
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) {
        return null;
    }

    foreach (read_json('users') as $user) {
        if (($user['id'] ?? '') === $id) {
            return $user;
        }
    }

    return null;
}

function current_user_id(): ?string
{
    return $_SESSION['user_id'] ?? null;
}

function is_admin(?array $user = null): bool
{
    $user = $user ?? current_user();
    return ($user['role'] ?? '') === 'admin';
}

function require_auth(): array
{
    $user = current_user();
    if (!$user) {
        if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
            json_response(['ok' => false, 'error' => 'Требуется вход.'], 401);
        }

        header('Location: /auth.php');
        exit;
    }

    return $user;
}

function require_admin(): array
{
    $user = require_auth();
    if (!is_admin($user)) {
        if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
            json_response(['ok' => false, 'error' => 'Доступ только для администратора.'], 403);
        }

        http_response_code(403);
        echo 'Доступ запрещен';
        exit;
    }

    return $user;
}

function find_listing(string $id): ?array
{
    foreach (read_json('listings') as $listing) {
        if (($listing['id'] ?? '') === $id) {
            return $listing;
        }
    }

    return null;
}

function approved_listings(): array
{
    return array_values(array_filter(read_json('listings'), static function (array $listing): bool {
        return ($listing['status'] ?? '') === 'approved';
    }));
}

function listing_image(array $listing): string
{
    $images = $listing['images'] ?? [];
    $image = is_array($images) && count($images) > 0 ? $images[0] : 'assets/images/apartment-1.jpg';
    return '/' . ltrim((string)$image, '/');
}

function listing_card(array $listing, bool $favorite = false): string
{
    $id = h($listing['id'] ?? '');
    $favoriteClass = $favorite ? ' is-active' : '';
    $favoriteLabel = $favorite ? 'В избранном' : 'Добавить в избранное';
    $badges = h(($listing['dealType'] ?? 'Продажа') . ' · ' . ($listing['type'] ?? 'Квартира'));

    return '<article class="listing-card" data-listing-id="' . $id . '">'
        . '<a class="listing-card__image" href="/listing.php?id=' . $id . '">'
        . '<img src="' . h(listing_image($listing)) . '" alt="' . h($listing['title'] ?? 'Объект') . '">'
        . '<span class="listing-card__badge">' . $badges . '</span>'
        . '</a>'
        . '<button class="icon-button favorite-toggle' . $favoriteClass . '" type="button" data-listing-id="' . $id . '" aria-label="' . h($favoriteLabel) . '">♡</button>'
        . '<div class="listing-card__body">'
        . '<a class="listing-card__title" href="/listing.php?id=' . $id . '">' . h($listing['title'] ?? '') . '</a>'
        . '<div class="listing-card__price">' . h(money_rub((int)($listing['priceRub'] ?? 0))) . '</div>'
        . '<div class="listing-card__meta">' . h(($listing['rooms'] ?? '') . '-комн. · ' . ($listing['area'] ?? '') . ' м² · ' . ($listing['floor'] ?? '') . '/' . ($listing['totalFloors'] ?? '') . ' этаж') . '</div>'
        . '<div class="listing-card__address">' . h(($listing['district'] ?? '') . ', ' . ($listing['address'] ?? '')) . '</div>'
        . '</div>'
        . '</article>';
}

function user_favorite_ids(?string $userId = null): array
{
    $userId = $userId ?? current_user_id();
    if (!$userId) {
        return [];
    }

    $ids = [];
    foreach (read_json('favorites') as $favorite) {
        if (($favorite['userId'] ?? '') === $userId) {
            $ids[] = $favorite['listingId'] ?? '';
        }
    }

    return array_values(array_filter($ids));
}

function validate_listing_payload(array $input): array
{
    $title = clean_text($input['title'] ?? '', 120);
    $type = clean_text($input['type'] ?? 'Квартира', 40);
    $dealType = clean_text($input['dealType'] ?? 'Продажа', 40);
    $district = clean_text($input['district'] ?? '', 80);
    $address = clean_text($input['address'] ?? '', 160);
    $description = clean_multiline($input['description'] ?? '', 1400);
    $image = clean_text($input['image'] ?? 'assets/images/apartment-1.jpg', 180);

    $price = (int)preg_replace('/\D+/', '', (string)($input['priceRub'] ?? 0));
    $rooms = (int)($input['rooms'] ?? 0);
    $area = (float)str_replace(',', '.', (string)($input['area'] ?? 0));
    $floor = (int)($input['floor'] ?? 0);
    $totalFloors = (int)($input['totalFloors'] ?? 0);

    $allowedTypes = ['Квартира', 'Дом', 'Комната', 'Апартаменты', 'Коммерческая'];
    $allowedDeals = ['Продажа', 'Аренда'];
    $allowedImages = [
        'assets/images/apartment-1.jpg',
        'assets/images/apartment-2.jpg',
        'assets/images/apartment-3.jpg',
        'assets/images/apartment-4.jpg',
        'assets/images/house-1.jpg',
        'assets/images/house-2.jpg',
    ];

    $errors = [];
    if (utf_len($title) < 8) {
        $errors[] = 'Название должно быть не короче 8 символов.';
    }
    if (!in_array($type, $allowedTypes, true)) {
        $errors[] = 'Некорректный тип объекта.';
    }
    if (!in_array($dealType, $allowedDeals, true)) {
        $errors[] = 'Некорректный тип сделки.';
    }
    if ($price < 10000 || $price > 500000000) {
        $errors[] = 'Укажите реальную цену в рублях.';
    }
    if ($rooms < 1 || $rooms > 12) {
        $errors[] = 'Количество комнат должно быть от 1 до 12.';
    }
    if ($area < 10 || $area > 1000) {
        $errors[] = 'Площадь должна быть от 10 до 1000 м².';
    }
    if ($floor < 1 || $totalFloors < 1 || $floor > $totalFloors || $totalFloors > 80) {
        $errors[] = 'Проверьте этаж и этажность дома.';
    }
    if (utf_len($district) < 3 || utf_len($address) < 5) {
        $errors[] = 'Укажите район и адрес.';
    }
    if (utf_len($description) < 30) {
        $errors[] = 'Описание должно быть не короче 30 символов.';
    }
    if (!in_array($image, $allowedImages, true)) {
        $image = 'assets/images/apartment-1.jpg';
    }

    if ($errors) {
        json_response(['ok' => false, 'error' => implode(' ', $errors)], 422);
    }

    return [
        'title' => $title,
        'type' => $type,
        'dealType' => $dealType,
        'priceRub' => $price,
        'district' => $district,
        'address' => $address,
        'rooms' => $rooms,
        'area' => $area,
        'floor' => $floor,
        'totalFloors' => $totalFloors,
        'description' => $description,
        'images' => [$image],
    ];
}

function init_storage(): void
{
    if (!is_dir(DATA_DIR)) {
        mkdir(DATA_DIR, 0775, true);
    }

    $defaults = [
        'users' => [],
        'favorites' => [],
        'requests' => [],
    ];

    foreach ($defaults as $name => $value) {
        $path = data_file($name);
        if (!file_exists($path)) {
            write_json($name, $value);
        }
    }

    if (!file_exists(data_file('listings'))) {
        write_json('listings', sample_listings());
    }

    update_json('users', static function (array &$users): void {
        foreach ($users as $user) {
            if (($user['login'] ?? '') === 'admin' || ($user['role'] ?? '') === 'admin') {
                return;
            }
        }

        $users[] = [
            'id' => 'usr_admin',
            'login' => 'admin',
            'email' => 'admin@teply-dom.local',
            'name' => 'Администратор',
            'role' => 'admin',
            'passwordHash' => password_hash('admin123', PASSWORD_DEFAULT),
            'createdAt' => now_iso(),
        ];
    });
}

function sample_listings(): array
{
    $admin = 'usr_admin';
    $created = now_iso();

    return [
        [
            'id' => 'lst_7c9bf41456d50dba',
            'ownerId' => $admin,
            'title' => '1-комнатная квартира в Академгородке',
            'type' => 'Квартира',
            'dealType' => 'Продажа',
            'priceRub' => 6100000,
            'district' => 'Октябрьский район',
            'address' => 'ул. Киренского, 24',
            'rooms' => 1,
            'area' => 36.5,
            'floor' => 6,
            'totalFloors' => 12,
            'description' => 'Светлая квартира рядом с университетом, остановками и зелёной зоной. Подходит для проживания или сдачи в аренду.',
            'images' => ['assets/images/apartment-3.jpg'],
            'status' => 'approved',
            'moderationComment' => '',
            'createdAt' => $created,
            'updatedAt' => $created,
        ],
        [
            'id' => 'lst_8f3b1a2c9d00aa01',
            'ownerId' => $admin,
            'title' => 'Светлая 2-комнатная квартира у Центрального парка',
            'type' => 'Квартира',
            'dealType' => 'Продажа',
            'priceRub' => 9350000,
            'district' => 'Центральный район',
            'address' => 'ул. Карла Маркса, 95',
            'rooms' => 2,
            'area' => 54.2,
            'floor' => 7,
            'totalFloors' => 16,
            'description' => 'Аккуратная квартира с современной кухней, тёплой лоджией и видом на исторический центр Красноярска. Подходит для семьи или инвестиционной покупки под аренду.',
            'images' => ['assets/images/apartment-1.jpg'],
            'status' => 'approved',
            'moderationComment' => '',
            'createdAt' => $created,
            'updatedAt' => $created,
        ],
        [
            'id' => 'lst_90ec1d7b41bb4422',
            'ownerId' => $admin,
            'title' => 'Евро-трёшка с панорамными окнами на Взлётке',
            'type' => 'Квартира',
            'dealType' => 'Продажа',
            'priceRub' => 12800000,
            'district' => 'Советский район',
            'address' => 'ул. Авиаторов, 41',
            'rooms' => 3,
            'area' => 72.5,
            'floor' => 12,
            'totalFloors' => 25,
            'description' => 'Просторная планировка, кухня-гостиная, две изолированные спальни и подземный паркинг. Рядом деловой центр, школы, кафе и остановки.',
            'images' => ['assets/images/apartment-2.jpg'],
            'status' => 'approved',
            'moderationComment' => '',
            'createdAt' => $created,
            'updatedAt' => $created,
        ],
        [
            'id' => 'lst_34bd2fd15a109003',
            'ownerId' => $admin,
            'title' => 'Уютная студия для аренды рядом с СФУ',
            'type' => 'Квартира',
            'dealType' => 'Аренда',
            'priceRub' => 38000,
            'district' => 'Октябрьский район',
            'address' => 'пр. Свободный, 79',
            'rooms' => 1,
            'area' => 28,
            'floor' => 5,
            'totalFloors' => 10,
            'description' => 'Готовая к проживанию студия с мебелью, техникой и быстрым интернетом. Удобный вариант для студента или молодого специалиста.',
            'images' => ['assets/images/apartment-3.jpg'],
            'status' => 'approved',
            'moderationComment' => '',
            'createdAt' => $created,
            'updatedAt' => $created,
        ],
        [
            'id' => 'lst_1a4009c2f6de9011',
            'ownerId' => $admin,
            'title' => 'Семейный дом с участком в Удачном',
            'type' => 'Дом',
            'dealType' => 'Продажа',
            'priceRub' => 21600000,
            'district' => 'Октябрьский район',
            'address' => 'мкр. Удачный, ул. Лесная, 18',
            'rooms' => 5,
            'area' => 168,
            'floor' => 1,
            'totalFloors' => 2,
            'description' => 'Тёплый дом из современных материалов, просторная терраса, гараж и благоустроенный участок. До центра можно доехать примерно за 25 минут.',
            'images' => ['assets/images/house-1.jpg'],
            'status' => 'approved',
            'moderationComment' => '',
            'createdAt' => $created,
            'updatedAt' => $created,
        ],
        [
            'id' => 'lst_64f2aa081bca7705',
            'ownerId' => $admin,
            'title' => 'Квартира с дизайнерской кухней на правом берегу',
            'type' => 'Квартира',
            'dealType' => 'Продажа',
            'priceRub' => 7850000,
            'district' => 'Кировский район',
            'address' => 'ул. Вавилова, 31',
            'rooms' => 2,
            'area' => 47.8,
            'floor' => 4,
            'totalFloors' => 9,
            'description' => 'Свежий ремонт, встроенная техника, тихий двор и вся инфраструктура в шаговой доступности. Документы готовы к сделке.',
            'images' => ['assets/images/apartment-4.jpg'],
            'status' => 'approved',
            'moderationComment' => '',
            'createdAt' => $created,
            'updatedAt' => $created,
        ],
        [
            'id' => 'lst_20ccdd92e8215506',
            'ownerId' => $admin,
            'title' => 'Таунхаус для большой семьи в Покровке',
            'type' => 'Дом',
            'dealType' => 'Продажа',
            'priceRub' => 18400000,
            'district' => 'Центральный район',
            'address' => 'ул. Караульная, 52',
            'rooms' => 4,
            'area' => 126,
            'floor' => 1,
            'totalFloors' => 2,
            'description' => 'Формат городского дома: собственный вход, два уровня, гардеробная, кабинет и место для семейных вечеров. Рядом детский сад и магазины.',
            'images' => ['assets/images/house-2.jpg'],
            'status' => 'approved',
            'moderationComment' => '',
            'createdAt' => $created,
            'updatedAt' => $created,
        ],
    ];
}

init_storage();
csrf_token();
