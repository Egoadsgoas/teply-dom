<?php
require_once dirname(__DIR__) . '/_boot.php';

$user = require_auth();
$action = $_GET['action'] ?? '';
$payload = request_payload();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Метод не поддерживается.'], 405);
}

validate_csrf($payload['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null));

if ($action === 'create') {
    $data = validate_listing_payload($payload);
    $listing = array_merge($data, [
        'id' => make_id('lst'),
        'ownerId' => $user['id'],
        'status' => is_admin($user) ? 'approved' : 'pending',
        'moderationComment' => '',
        'createdAt' => now_iso(),
        'updatedAt' => now_iso(),
    ]);

    update_json('listings', static function (array &$listings) use ($listing): void {
        array_unshift($listings, $listing);
    });

    json_response(['ok' => true, 'listing' => $listing]);
}

if ($action === 'update') {
    $id = clean_text($payload['id'] ?? '', 80);
    $data = validate_listing_payload($payload);
    $updated = null;

    update_json('listings', static function (array &$listings) use ($id, $data, $user, &$updated): void {
        foreach ($listings as &$listing) {
            if (($listing['id'] ?? '') !== $id) {
                continue;
            }
            if (!is_admin($user) && ($listing['ownerId'] ?? '') !== ($user['id'] ?? '')) {
                json_response(['ok' => false, 'error' => 'Нельзя редактировать чужое объявление.'], 403);
            }
            $listing = array_merge($listing, $data, [
                'status' => is_admin($user) ? ($listing['status'] ?? 'approved') : 'pending',
                'updatedAt' => now_iso(),
            ]);
            $updated = $listing;
            return;
        }
    });

    if (!$updated) {
        json_response(['ok' => false, 'error' => 'Объявление не найдено.'], 404);
    }

    json_response(['ok' => true, 'listing' => $updated]);
}

if ($action === 'delete') {
    $id = clean_text($payload['id'] ?? '', 80);
    $deleted = false;

    update_json('listings', static function (array &$listings) use ($id, $user, &$deleted): void {
        foreach ($listings as $index => $listing) {
            if (($listing['id'] ?? '') !== $id) {
                continue;
            }
            if (!is_admin($user) && ($listing['ownerId'] ?? '') !== ($user['id'] ?? '')) {
                json_response(['ok' => false, 'error' => 'Нельзя удалить чужое объявление.'], 403);
            }
            array_splice($listings, $index, 1);
            $deleted = true;
            return;
        }
    });

    if (!$deleted) {
        json_response(['ok' => false, 'error' => 'Объявление не найдено.'], 404);
    }

    update_json('favorites', static function (array &$favorites) use ($id): void {
        $favorites = array_values(array_filter($favorites, static fn(array $item): bool => ($item['listingId'] ?? '') !== $id));
    });
    update_json('requests', static function (array &$requests) use ($id): void {
        $requests = array_values(array_filter($requests, static fn(array $item): bool => ($item['listingId'] ?? '') !== $id));
    });

    json_response(['ok' => true]);
}

if (in_array($action, ['approve', 'reject'], true)) {
    if (!is_admin($user)) {
        json_response(['ok' => false, 'error' => 'Доступ только для администратора.'], 403);
    }

    $id = clean_text($payload['id'] ?? '', 80);
    $comment = clean_text($payload['comment'] ?? '', 180);
    $updated = null;
    update_json('listings', static function (array &$listings) use ($id, $action, $comment, &$updated): void {
        foreach ($listings as &$listing) {
            if (($listing['id'] ?? '') === $id) {
                $listing['status'] = $action === 'approve' ? 'approved' : 'rejected';
                $listing['moderationComment'] = $action === 'reject' ? ($comment ?: 'Объявление нужно доработать.') : '';
                $listing['updatedAt'] = now_iso();
                $updated = $listing;
                return;
            }
        }
    });

    if (!$updated) {
        json_response(['ok' => false, 'error' => 'Объявление не найдено.'], 404);
    }

    json_response(['ok' => true, 'listing' => $updated]);
}

json_response(['ok' => false, 'error' => 'Неизвестное действие.'], 404);
