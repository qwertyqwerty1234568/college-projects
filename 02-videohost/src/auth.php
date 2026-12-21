<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

// Текущий пользователь из сессии (или null для гостя)
function current_user(): ?array
{
    static $loaded = false;
    static $cached = null;

    if ($loaded) {
        return $cached;
    }
    $loaded = true;

    $uid = $_SESSION['user_id'] ?? null;
    if (!is_int($uid) && !(is_string($uid) && ctype_digit($uid))) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT id, username, display_name, email, role, avatar_color, created_at FROM users WHERE id = :id'
    );
    $stmt->execute([':id' => (int)$uid]);
    $user = $stmt->fetch();
    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }
    $user['id'] = (int)$user['id'];
    $cached = $user;
    return $cached;
}

// Вход по логину или email
function login_user(string $identifier, string $password): array
{
    $identifier = trim($identifier);
    if ($identifier === '' || $password === '') {
        return ['ok' => false, 'error' => 'Введите логин (или e-mail) и пароль.'];
    }

    $stmt = db()->prepare(
        'SELECT id, username, display_name, email, password_hash, role, avatar_color
         FROM users
         WHERE username = :id1 OR email = :id2
         LIMIT 1'
    );
    $stmt->execute([':id1' => $identifier, ':id2' => $identifier]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['ok' => false, 'error' => 'Неверный логин или пароль.'];
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)$user['id'];
    unset($_SESSION['csrf_token']);
    csrf_token();

    return ['ok' => true, 'user' => $user];
}

// Регистрация нового пользователя с проверкой полей
function register_user(
    string $username,
    string $displayName,
    string $email,
    string $password,
    string $passwordConfirm
): array {
    $username = trim($username);
    $displayName = trim($displayName);
    $email = trim(mb_strtolower($email, 'UTF-8'));

    if (!preg_match('/^[a-zA-Z0-9_.-]{3,32}$/', $username)) {
        return ['ok' => false, 'error' => 'Логин должен содержать 3–32 символа: латиница, цифры, точка, дефис или подчёркивание.'];
    }
    if (mb_strlen($displayName, 'UTF-8') < 2 || mb_strlen($displayName, 'UTF-8') > 50) {
        return ['ok' => false, 'error' => 'Отображаемое имя должно быть от 2 до 50 символов.'];
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Укажите корректный адрес электронной почты.'];
    }
    if (mb_strlen($password, 'UTF-8') < 6) {
        return ['ok' => false, 'error' => 'Пароль должен содержать не менее 6 символов.'];
    }
    if ($password !== $passwordConfirm) {
        return ['ok' => false, 'error' => 'Пароли не совпадают.'];
    }

    $check = db()->prepare('SELECT id, username, email FROM users WHERE username = :u OR email = :e LIMIT 1');
    $check->execute([':u' => $username, ':e' => $email]);
    $existing = $check->fetch();
    if ($existing) {
        if (strcasecmp($existing['username'], $username) === 0) {
            return ['ok' => false, 'error' => 'Этот логин уже занят. Выберите другой.'];
        }
        return ['ok' => false, 'error' => 'Пользователь с таким e-mail уже зарегистрирован.'];
    }

    $palette = ['#B84A1A', '#1E6252', '#181715', '#8F530B', '#55524B', '#9E2B25', '#2F5266'];
    $color = $palette[random_int(0, count($palette) - 1)];

    $stmt = db()->prepare(
        'INSERT INTO users (username, display_name, email, password_hash, role, avatar_color)
         VALUES (:username, :display_name, :email, :password_hash, :role, :avatar_color)'
    );
    $stmt->execute([
        ':username' => $username,
        ':display_name' => $displayName,
        ':email' => $email,
        ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ':role' => 'user',
        ':avatar_color' => $color,
    ]);

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int)db()->lastInsertId();
    unset($_SESSION['csrf_token']);
    csrf_token();

    return ['ok' => true, 'user_id' => (int)$_SESSION['user_id']];
}

// Выход и сброс cookie сессии
function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
}

// Требует вход; гостя перенаправляет на /login.php
function require_login(string $message = 'Войдите в аккаунт, чтобы продолжить.'): array
{
    $user = current_user();
    if ($user === null) {
        flash_set('warning', $message);
        $next = $_SERVER['REQUEST_URI'] ?? '/';
        redirect('/login.php?next=' . urlencode($next));
    }
    return $user;
}

// Требует роль admin; иначе возвращает 403
function require_admin(): array
{
    $user = current_user();
    if ($user === null) {
        flash_set('warning', 'Для доступа к панели администратора необходимо войти.');
        redirect('/login.php?next=' . urlencode('/admin.php'));
    }
    if (!is_admin($user)) {
        http_response_code(403);
        require_once __DIR__ . '/layout.php';
        render_header('Доступ запрещён', $user, 'admin');
        echo '<section class="container page-section">';
        echo '<div class="empty-state paper-box">';
        echo '<div class="empty-code mono">403 · Доступ закрыт</div>';
        echo '<h1>Недостаточно прав</h1>';
        echo '<p class="muted">Журнал редакции доступен только пользователям с ролью Редактор</p>';
        echo '<a href="/index.php" class="btn btn-primary">Вернуться к ленте</a>';
        echo '</div></section>';
        render_footer();
        exit;
    }
    return $user;
}
