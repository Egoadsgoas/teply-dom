<?php
require_once dirname(__DIR__) . '/_boot.php';

$action = $_GET['action'] ?? '';
$payload = request_payload();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf($payload['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null));
}

if ($action === 'me') {
    json_response(['ok' => true, 'user' => current_user()]);
}

if ($action === 'logout') {
    $_SESSION = [];
    session_destroy();
    json_response(['ok' => true]);
}

if ($action === 'register') {
    $name = clean_text($payload['name'] ?? '', 80);
    $email = utf_lower(clean_text($payload['email'] ?? '', 120));
    $password = (string)($payload['password'] ?? '');
    $passwordRepeat = (string)($payload['passwordRepeat'] ?? '');

    if (utf_len($name) < 2) {
        json_response(['ok' => false, 'error' => 'Укажите имя.'], 422);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_response(['ok' => false, 'error' => 'Укажите корректную почту.'], 422);
    }
    if (strlen($password) < 6 || $password !== $passwordRepeat) {
        json_response(['ok' => false, 'error' => 'Пароль должен быть от 6 символов и совпадать с повтором.'], 422);
    }

    $created = update_json('users', static function (array &$users) use ($name, $email, $password): array {
        foreach ($users as $user) {
            if (utf_lower($user['email'] ?? '') === $email || utf_lower($user['login'] ?? '') === $email) {
                json_response(['ok' => false, 'error' => 'Пользователь с такой почтой уже есть.'], 409);
            }
        }

        $user = [
            'id' => make_id('usr'),
            'login' => $email,
            'email' => $email,
            'name' => $name,
            'role' => 'user',
            'passwordHash' => password_hash($password, PASSWORD_DEFAULT),
            'createdAt' => now_iso(),
        ];
        $users[] = $user;
        return $user;
    });

    $_SESSION['user_id'] = $created['id'];
    json_response(['ok' => true, 'user' => $created]);
}

if ($action === 'login') {
    $identity = utf_lower(clean_text($payload['identity'] ?? '', 120));
    $password = (string)($payload['password'] ?? '');

    foreach (read_json('users') as $user) {
        $login = utf_lower($user['login'] ?? '');
        $email = utf_lower($user['email'] ?? '');
        if (($identity === $login || $identity === $email) && password_verify($password, $user['passwordHash'] ?? '')) {
            $_SESSION['user_id'] = $user['id'];
            json_response(['ok' => true, 'user' => $user]);
        }
    }

    json_response(['ok' => false, 'error' => 'Неверный логин или пароль.'], 401);
}

json_response(['ok' => false, 'error' => 'Неизвестное действие.'], 404);
