<?php
declare(strict_types=1);

// Роутер для встроенного сервера: php -S 127.0.0.1:8082 -t public public/router.php
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$publicDir = __DIR__;
$target = realpath($publicDir . $uri);

// Статические файлы (CSS, JS, картинки) отдаём напрямую
if ($uri !== '/' && $target !== false && str_starts_with($target, $publicDir) && is_file($target)) {
    if (pathinfo($target, PATHINFO_EXTENSION) === 'php') {
        require $target;
        return true;
    }
    return false;
}

// Корень сайта ведёт на главную ленту
if ($uri === '/' || $uri === '') {
    require $publicDir . '/index.php';
    return true;
}

// Поддержка адресов без .php (например, /watch -> /watch.php)
$phpCandidate = realpath($publicDir . rtrim($uri, '/') . '.php');
if ($phpCandidate !== false && str_starts_with($phpCandidate, $publicDir) && is_file($phpCandidate)) {
    require $phpCandidate;
    return true;
}

// Страница 404
http_response_code(404);
require_once dirname(__DIR__) . '/src/auth.php';
require_once dirname(__DIR__) . '/src/layout.php';
render_header('Страница не найдена', current_user(), '');
echo '<section class="container page-section"><div class="empty-state paper-box">';
echo '<div class="empty-code mono">404</div>';
echo '<h1>Страница не найдена</h1>';
echo '<p class="muted">Запрошенный адрес не существует или был перемещён.</p>';
echo '<a href="/index.php" class="btn btn-primary">Вернуться к ленте</a>';
echo '</div></section>';
render_footer();
return true;
