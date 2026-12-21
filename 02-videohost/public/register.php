<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/auth.php';
require_once dirname(__DIR__) . '/src/layout.php';

if (current_user() !== null) {
    redirect('/index.php');
}

$error = '';
$old = [
    'username' => '',
    'display_name' => '',
    'email' => '',
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verify_csrf(request_csrf_token())) {
        $error = 'Ошибка безопасности (неверный CSRF-токен). Обновите страницу.';
    } else {
        $old['username'] = trim((string)($_POST['username'] ?? ''));
        $old['display_name'] = trim((string)($_POST['display_name'] ?? ''));
        $old['email'] = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $passwordConfirm = (string)($_POST['password_confirm'] ?? '');

        $res = register_user(
            $old['username'],
            $old['display_name'],
            $old['email'],
            $password,
            $passwordConfirm
        );
        if ($res['ok']) {
            flash_set('success', 'Аккаунт создан для архива «' . APP_NAME . '»');
            redirect('/index.php');
        }
        $error = $res['error'];
    }
}

render_header('Регистрация', null, 'register');
?>

<section class="container page-section auth-section">
    <div class="auth-card paper-box">
        <div class="auth-header">
            <div class="hero-eyebrow mono">
                <span class="eyebrow-dot"></span>
                <span>Новый автор</span>
            </div>
            <h1>Регистрация в <?= e(APP_NAME) ?></h1>
            <p class="muted">Создайте профиль, чтобы публиковать собственные ролики и оставлять отзывы</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form action="/register.php" method="post" class="auth-form">
            <?= csrf_field() ?>

            <div class="form-group">
                <label for="username">Логин (латиница, цифры)</label>
                <input type="text" name="username" id="username" value="<?= e($old['username']) ?>" pattern="[a-zA-Z0-9_.\-]{3,32}" placeholder="pavel_film" autocomplete="username" required>
            </div>

            <div class="form-group">
                <label for="display_name">Имя автора</label>
                <input type="text" name="display_name" id="display_name" value="<?= e($old['display_name']) ?>" minlength="2" maxlength="50" placeholder="Павел Крылов" required>
            </div>

            <div class="form-group">
                <label for="email">Электронная почта</label>
                <input type="email" name="email" id="email" value="<?= e($old['email']) ?>" placeholder="pavel@example.com" autocomplete="email" required>
            </div>

            <div class="form-grid-2">
                <div class="form-group">
                    <label for="password">Пароль</label>
                    <input type="password" name="password" id="password" minlength="6" autocomplete="new-password" placeholder="Минимум 6 символов" required>
                </div>
                <div class="form-group">
                    <label for="password_confirm">Повтор пароля</label>
                    <input type="password" name="password_confirm" id="password_confirm" minlength="6" autocomplete="new-password" placeholder="Повторите пароль" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Создать аккаунт</button>
        </form>

        <div class="auth-switch">
            Уже есть профиль? <a href="/login.php">Войти</a>
        </div>
    </div>
</section>

<?php render_footer(); ?>
