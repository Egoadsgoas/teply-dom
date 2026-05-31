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
    $listingId = clean_text($payload['listingId'] ?? '', 80);
    $visitDate = clean_text($payload['visitDate'] ?? '', 20);
    $message = clean_multiline($payload['message'] ?? '', 600);
    $listing = find_listing($listingId);

    if (!$listing || ($listing['status'] ?? '') !== 'approved') {
        json_response(['ok' => false, 'error' => 'Объект недоступен.'], 404);
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $visitDate)) {
        json_response(['ok' => false, 'error' => 'Выберите дату просмотра.'], 422);
    }

    $request = [
        'id' => make_id('req'),
        'userId' => $user['id'],
        'listingId' => $listingId,
        'visitDate' => $visitDate,
        'message' => $message,
        'status' => 'new',
        'createdAt' => now_iso(),
        'updatedAt' => now_iso(),
    ];
    update_json('requests', static function (array &$requests) use ($request): void {
        array_unshift($requests, $request);
    });
    json_response(['ok' => true, 'request' => $request]);
}

if ($action === 'delete') {
    $id = clean_text($payload['id'] ?? '', 80);
    $deleted = false;
    update_json('requests', static function (array &$requests) use ($id, $user, &$deleted): void {
        foreach ($requests as $index => $request) {
            if (($request['id'] ?? '') !== $id) {
                continue;
            }
            if (!is_admin($user) && ($request['userId'] ?? '') !== $user['id']) {
                json_response(['ok' => false, 'error' => 'Нельзя удалить чужую заявку.'], 403);
            }
            array_splice($requests, $index, 1);
            $deleted = true;
            return;
        }
    });
    if (!$deleted) {
        json_response(['ok' => false, 'error' => 'Заявка не найдена.'], 404);
    }
    json_response(['ok' => true]);
}

if ($action === 'status') {
    if (!is_admin($user)) {
        json_response(['ok' => false, 'error' => 'Доступ только для администратора.'], 403);
    }
    $id = clean_text($payload['id'] ?? '', 80);
    $status = clean_text($payload['status'] ?? '', 20);
    if (!in_array($status, ['new', 'confirmed', 'done', 'cancelled'], true)) {
        json_response(['ok' => false, 'error' => 'Некорректный статус.'], 422);
    }
    update_json('requests', static function (array &$requests) use ($id, $status): void {
        foreach ($requests as &$request) {
            if (($request['id'] ?? '') === $id) {
                $request['status'] = $status;
                $request['updatedAt'] = now_iso();
                return;
            }
        }
    });
    json_response(['ok' => true]);
}

json_response(['ok' => false, 'error' => 'Неизвестное действие.'], 404);
