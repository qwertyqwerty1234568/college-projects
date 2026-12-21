<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/auth.php';
require_once dirname(__DIR__) . '/src/layout.php';

$existingUser = current_user();
if ($existingUser !== null) {
    redirect('/index.php');
}

$next = (string)($_GET['next'] ?? $_POST['next'] ?? '/index.php');
if ($next === '' || !str_starts_with($next, '/') || str_starts_with($next, '//')) {
    $next = '/index.php';
}

$error = '';
$loginValue = '';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    if (!verify_csrf(request_csrf_token())) {
        $error = 'Ошибка безопасности (неверный CSRF-токен). Обновите страницу.';
    } else {
        $loginValue = trim((string)($_POST['login'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $res = login_user($loginValue, $password);
        if ($res['ok']) {
            flash_set('success', 'Вы вошли как ' . $res['user']['display_name']);
            redirect($next);
        }
        $error = $res['error'];
    }
}

render_header('Вход', null, 'login');
?>

<section class="container page-section auth-section">
    <div class="auth-card paper-box">
        <div class="auth-header">
            <div class="hero-eyebrow mono">
                <span class="eyebrow-dot"></span>
                <span>Авторизация</span>
            </div>
            <h1>Вход в <?= e(APP_NAME) ?></h1>
            <p class="muted">Войдите, чтобы загружать катушки, ставить оценки и писать заметки</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form action="/login.php" method="post" class="auth-form" id="loginForm">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">

            <div class="form-group">
                <label for="loginInput">Логин или e-mail</label>
                <input type="text" name="login" id="loginInput" value="<?= e($loginValue) ?>" autocomplete="username" placeholder="olga или olga@plenka.local" required>
            </div>

            <div class="form-group">
                <label for="passwordInput">Пароль</label>
                <input type="password" name="password" id="passwordInput" autocomplete="current-password" placeholder="Введите пароль" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Войти</button>
        </form>

        <div class="auth-switch">
            Впервые здесь? <a href="/register.php">Создать аккаунт</a>
        </div>

        <div class="demo-creds">
            <div class="demo-creds-title mono">Демо-профили для быстрого входа</div>
            <div class="demo-creds-grid">
                <button type="button" class="demo-cred-btn js-fill-login" data-login="admin" data-pass="admin123">
                    <strong>Редактор (Кирилл)</strong>
                    <span class="mono">admin / admin123</span>
                </button>
                <button type="button" class="demo-cred-btn js-fill-login" data-login="olga" data-pass="user123">
                    <strong>Автор (Ольга)</strong>
                    <span class="mono">olga / user123</span>
                </button>
                <button type="button" class="demo-cred-btn js-fill-login" data-login="denis" data-pass="user123">
                    <strong>Автор (Денис)</strong>
                    <span class="mono">denis / user123</span>
                </button>
            </div>
        </div>
    </div>
</section>

<?php render_footer(); ?>
