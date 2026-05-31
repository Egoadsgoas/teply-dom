<?php
require_once dirname(__DIR__) . '/_boot.php';

$user = require_auth();
$action = $_GET['action'] ?? '';
$payload = request_payload();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Метод не поддерживается.'], 405);
}

validate_csrf($payload['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null));

$listingId = clean_text($payload['listingId'] ?? '', 80);
$listing = find_listing($listingId);
if (!$listing || ($listing['status'] ?? '') !== 'approved') {
    json_response(['ok' => false, 'error' => 'Объект недоступен.'], 404);
}

if ($action === 'toggle') {
    $isFavorite = false;
    update_json('favorites', static function (array &$favorites) use ($user, $listingId, &$isFavorite): void {
        foreach ($favorites as $index => $favorite) {
            if (($favorite['userId'] ?? '') === $user['id'] && ($favorite['listingId'] ?? '') === $listingId) {
                array_splice($favorites, $index, 1);
                $isFavorite = false;
                return;
            }
        }

        $favorites[] = [
            'id' => make_id('fav'),
            'userId' => $user['id'],
            'listingId' => $listingId,
            'createdAt' => now_iso(),
        ];
        $isFavorite = true;
    });

    json_response(['ok' => true, 'favorite' => $isFavorite]);
}

if ($action === 'delete') {
    update_json('favorites', static function (array &$favorites) use ($user, $listingId): void {
        $favorites = array_values(array_filter($favorites, static function (array $favorite) use ($user, $listingId): bool {
            return !(($favorite['userId'] ?? '') === $user['id'] && ($favorite['listingId'] ?? '') === $listingId);
        }));
    });
    json_response(['ok' => true]);
}

json_response(['ok' => false, 'error' => 'Неизвестное действие.'], 404);
