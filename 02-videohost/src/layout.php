<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

// Встроенная SVG-иконка из общего набора
function ui_icon(string $name, int $size = 16, string $class = ''): string
{
    $paths = [
        'search' => '<circle cx="11" cy="11" r="7"/><line x1="20" y1="20" x2="16.2" y2="16.2"/>',
        'upload' => '<path d="M12 16V4m0 0-4 4m4-4 4 4M4 17v2a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-2"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        'thumbs-up' => '<path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3H14Z"/><path d="M7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"/>',
        'thumbs-down' => '<path d="M10 15v4a3 3 0 0 0 3 3l4-9V2H5.72a2 2 0 0 0-2 1.7l-1.38 9a2 2 0 0 0 2 2.3H10Z"/><path d="M17 2h2.67A2.31 2.31 0 0 1 22 4v7a2.31 2.31 0 0 1-2.33 2H17"/>',
        'message-square' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v10Z"/>',
        'arrow-right' => '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
        'play' => '<polygon points="6 4 20 12 6 20 6 4"/>',
        'plus' => '<path d="M12 5v14"/><path d="M5 12h14"/>',
        'x' => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
        'menu' => '<path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/>',
        'film' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 4v16M17 4v16M3 9h4M3 15h4M17 9h4M17 15h4"/>',
        'shield' => '<path d="M12 3 5 6v6c0 4.5 3 7.5 7 9 4-1.5 7-4.5 7-9V6l-7-3Z"/>',
        'trash' => '<path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M6 6l1 14h10l1-14"/>',
        'lock' => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
    ];
    $inner = $paths[$name] ?? '';
    if ($inner === '') {
        return '';
    }
    $cls = $class !== '' ? ' class="ui-icon ' . e($class) . '"' : ' class="ui-icon"';
    return sprintf(
        '<svg%s viewBox="0 0 24 24" width="%d" height="%d" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%s</svg>',
        $cls,
        $size,
        $size,
        $inner
    );
}

// Шапка сайта и <head>
function render_header(string $title, ?array $user, string $activeNav = 'home', string $searchQuery = ''): void
{
    $flash = flash_get();
    $roleLabel = 'Гость';
    $roleClass = 'role-guest';
    if ($user !== null) {
        if (is_admin($user)) {
            $roleLabel = 'Редактор';
            $roleClass = 'role-admin';
        } else {
            $roleLabel = 'Автор';
            $roleClass = 'role-user';
        }
    }
    $bodyData = sprintf(
        'data-csrf="%s" data-logged-in="%s" data-is-admin="%s"',
        e(csrf_token()),
        $user !== null ? '1' : '0',
        is_admin($user) ? '1' : '0'
    );
    ?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> — <?= e(APP_NAME) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:wght@400;500&family=IBM+Plex+Sans:wght@400;500;600&family=Unbounded:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='10' fill='%23181715'/%3E%3Crect x='6' y='10' width='6' height='10' rx='2' fill='%23F4F1EA'/%3E%3Crect x='6' y='27' width='6' height='10' rx='2' fill='%23F4F1EA'/%3E%3Crect x='6' y='44' width='6' height='10' rx='2' fill='%23F4F1EA'/%3E%3Crect x='52' y='10' width='6' height='10' rx='2' fill='%23F4F1EA'/%3E%3Crect x='52' y='27' width='6' height='10' rx='2' fill='%23F4F1EA'/%3E%3Crect x='52' y='44' width='6' height='10' rx='2' fill='%23F4F1EA'/%3E%3Cpolygon points='26,20 44,32 26,44' fill='%23B84A1A'/%3E%3C/svg%3E">
</head>
<body <?= $bodyData ?>>
<header class="site-header">
    <div class="header-inner">
        <div class="header-left">
            <a href="/index.php" class="brand" aria-label="<?= e(APP_NAME) ?> — <?= e(APP_TAGLINE) ?>">
                <span class="brand-sprocket" aria-hidden="true">
                    <span class="sp-col"><i></i><i></i><i></i></span>
                    <span class="sp-play"></span>
                    <span class="sp-col"><i></i><i></i><i></i></span>
                </span>
                <span class="brand-stack">
                    <span class="brand-word"><?= e(APP_NAME) ?></span>
                    <span class="brand-sub">Архив роликов</span>
                </span>
            </a>
        </div>

        <form class="header-search" action="/index.php" method="get" role="search">
            <?= ui_icon('search', 16, 'search-icon') ?>
            <input type="search" name="q" value="<?= e($searchQuery) ?>" placeholder="Поиск по роликам и авторам" aria-label="Поиск видео">
            <button type="submit" class="search-btn">Найти</button>
        </form>

        <nav class="header-nav" id="mainNav" aria-label="Основная навигация">
            <a href="/index.php" class="nav-link <?= $activeNav === 'home' ? 'active' : '' ?>">Лента</a>
            <?php if ($user !== null): ?>
                <a href="/my-videos.php" class="nav-link <?= $activeNav === 'my' ? 'active' : '' ?>">Мои ролики</a>
                <?php if (is_admin($user)): ?>
                    <a href="/admin.php" class="nav-link nav-admin <?= $activeNav === 'admin' ? 'active' : '' ?>">Модерация</a>
                <?php endif; ?>
                <a href="/upload.php" class="btn btn-primary btn-sm">
                    <?= ui_icon('upload', 16) ?>
                    <span>Загрузить</span>
                </a>
                <div class="user-menu">
                    <span class="avatar avatar-sm" style="background: <?= e($user['avatar_color']) ?>" title="<?= e($user['display_name']) ?>">
                        <?= e(user_initials($user['display_name'])) ?>
                    </span>
                    <div class="user-meta">
                        <span class="user-name"><?= e($user['display_name']) ?></span>
                        <span class="role-tag <?= e($roleClass) ?>"><?= e($roleLabel) ?></span>
                    </div>
                    <form action="/logout.php" method="post" class="inline-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-ghost btn-sm" title="Выйти из аккаунта">Выход</button>
                    </form>
                </div>
            <?php else: ?>
                <a href="/login.php" class="nav-link <?= $activeNav === 'login' ? 'active' : '' ?>">Войти</a>
                <button type="button" class="btn btn-primary btn-sm js-auth-prompt" data-reason="Чтобы загружать ролики в архив «<?= e(APP_NAME) ?>», войдите или зарегистрируйтесь">
                    <?= ui_icon('upload', 16) ?>
                    <span>Загрузить</span>
                </button>
            <?php endif; ?>
        </nav>

        <button type="button" class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Открыть меню" aria-expanded="false">
            <?= ui_icon('menu', 18) ?>
        </button>
    </div>
</header>

<main class="main-content">
<?php if ($flash !== null): ?>
    <div class="container flash-wrap">
        <div class="alert alert-<?= e($flash['type']) ?>" role="status">
            <span><?= e($flash['message']) ?></span>
            <button type="button" class="alert-close" aria-label="Закрыть"><?= ui_icon('x', 16) ?></button>
        </div>
    </div>
<?php endif; ?>
    <?php
}

// Подвал, модальное окно входа и контейнер уведомлений
function render_footer(): void
{
    ?>
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <div class="footer-brand-line">
            <span class="footer-logo"><?= e(APP_NAME) ?></span>
            <span class="mono muted small">· <?= e(APP_TAGLINE) ?> · HTTP 206 Range · Роли и модерация</span>
        </div>
        <div class="footer-links">
            <a href="/index.php">Лента</a>
            <a href="/my-videos.php">Мои ролики</a>
            <a href="/upload.php">Загрузить</a>
            <a href="/admin.php">Архив / Админ</a>
        </div>
    </div>
</footer>

<!-- Модальное окно с предложением войти -->
<div class="modal-backdrop" id="authPromptModal" hidden>
    <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="authPromptTitle">
        <button type="button" class="modal-close" data-close-modal="authPromptModal" aria-label="Закрыть"><?= ui_icon('x', 16) ?></button>
        <div class="modal-kicker">Доступ для авторов</div>
        <h2 id="authPromptTitle">Войдите, чтобы продолжить</h2>
        <p class="muted" id="authPromptText">Эта возможность доступна зарегистрированным пользователям архива</p>
        <div class="modal-actions">
            <a href="/login.php" class="btn btn-primary">Войти</a>
            <a href="/register.php" class="btn btn-outline">Создать аккаунт</a>
        </div>
    </div>
</div>

<!-- Уведомления -->
<div class="toast-stack" id="toastStack" aria-live="polite" aria-atomic="true"></div>

<script src="/assets/js/app.js"></script>
</body>
</html>
    <?php
}

// Карточка ролика в каталоге
function render_video_card(array $v, ?array $user): void
{
    $id = (int)$v['id'];
    $frameNo = format_frame_no($id);
    $status = (string)($v['status'] ?? 'active');
    $badge = status_badge_meta($status);
    $thumbUrl = video_thumb_url($v);
    $duration = format_duration((int)($v['duration_sec'] ?? 0));
    $showModStamp = $status !== 'active';
    $isDemo = empty($v['video_file']);
    ?>
<article class="video-card <?= $status === 'blocked' ? 'is-blocked' : ($status === 'hidden' ? 'is-hidden' : '') ?>">
    <a href="/watch.php?id=<?= $id ?>" class="video-thumb-link">
        <div class="video-thumb <?= $status === 'age_18' ? 'is-age18' : '' ?>">
            <?php if ($thumbUrl !== ''): ?>
                <img src="<?= e($thumbUrl) ?>" alt="<?= e($v['title']) ?>" loading="lazy">
            <?php else: ?>
                <div class="thumb-placeholder">
                    <span class="mono"><?= e($frameNo) ?></span>
                </div>
            <?php endif; ?>
            <div class="thumb-overlay">
                <span class="play-chip"><?= ui_icon('play', 16) ?><span>Смотреть</span></span>
            </div>
            <?php if ($showModStamp): ?>
                <span class="status-stamp overlay-stamp <?= e($badge['class']) ?>"><?= e($badge['short']) ?></span>
            <?php elseif ($isDemo): ?>
                <span class="frame-chip"><?= e($frameNo) ?></span>
            <?php endif; ?>
        </div>
    </a>

    <div class="card-mono-strip">
        <span class="mono strip-cat"><?= e($v['category']) ?></span>
        <span class="mono strip-right">
            <?php if ($duration !== '—'): ?>
                <span><?= e($duration) ?></span>
                <span class="sep">·</span>
            <?php endif; ?>
            <span><?= (int)$v['views'] ?> просм.</span>
        </span>
    </div>

    <div class="video-card-body">
        <h3 class="video-card-title">
            <a href="/watch.php?id=<?= $id ?>"><?= e($v['title']) ?></a>
        </h3>
        <div class="video-card-footer">
            <div class="video-card-author">
                <span class="avatar avatar-xs" style="background: <?= e($v['author_color'] ?? '#B84A1A') ?>" title="<?= e($v['author_name']) ?>">
                    <?= e(user_initials((string)$v['author_name'])) ?>
                </span>
                <span class="author-name-text"><?= e($v['author_name']) ?></span>
                <?php if (($v['author_role'] ?? '') === 'admin'): ?>
                    <span class="role-mini" title="Редактор">Ред</span>
                <?php endif; ?>
            </div>
            <div class="video-card-meta mono">
                <span class="metric-inline" title="Нравится"><?= ui_icon('thumbs-up', 16) ?><span><?= (int)($v['likes_count'] ?? 0) ?></span></span>
                <span class="sep">·</span>
                <span><?= e(time_ago_ru((string)$v['created_at'])) ?></span>
            </div>
        </div>
    </div>
</article>
    <?php
}
