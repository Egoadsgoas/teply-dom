<?php
require_once __DIR__ . '/_boot.php';
require_once teply_dom_app_path('layout.php');

if (current_user()) {
    header('Location: /dashboard.php');
    exit;
}

render_header('Вход и регистрация', '');
?>
<section class="auth-page">
    <div class="auth-visual">
        <img src="/assets/images/auth.jpg" alt="Консультация по недвижимости">
    </div>
    <div class="auth-panel">
        <div class="tabs" data-tabs>
            <button class="is-active" type="button" data-tab-target="login">Вход</button>
            <button type="button" data-tab-target="register">Регистрация</button>
        </div>
        <form class="auth-form is-active" data-auth-form="login">
            <h1>Войдите в кабинет</h1>
            <label>
                Email или логин
                <input name="identity" autocomplete="username" placeholder="admin или email@example.ru" required>
            </label>
            <label>
                Пароль
                <input name="password" type="password" autocomplete="current-password" required>
            </label>
            <button class="button button--primary button--wide" type="submit">Войти</button>
            <p class="muted">Админ: <strong>admin</strong> / <strong>admin123</strong></p>
        </form>
        <form class="auth-form" data-auth-form="register" id="register">
            <h1>Создайте аккаунт</h1>
            <label>
                Имя
                <input name="name" autocomplete="name" placeholder="Данила" required>
            </label>
            <label>
                Email
                <input name="email" type="email" autocomplete="email" placeholder="you@example.ru" required>
            </label>
            <label>
                Пароль
                <input name="password" type="password" autocomplete="new-password" minlength="6" required>
            </label>
            <label>
                Повтор пароля
                <input name="passwordRepeat" type="password" autocomplete="new-password" minlength="6" required>
            </label>
            <button class="button button--primary button--wide" type="submit">Зарегистрироваться</button>
        </form>
    </div>
</section>
<script src="/assets/js/auth.js"></script>
<?php render_footer(); ?>
