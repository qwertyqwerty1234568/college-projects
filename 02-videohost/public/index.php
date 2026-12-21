<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/auth.php';
require_once dirname(__DIR__) . '/src/videos.php';
require_once dirname(__DIR__) . '/src/layout.php';

$user = current_user();
$category = trim((string)($_GET['category'] ?? ''));
if ($category !== '' && !isset(CATEGORIES[$category])) {
    $category = '';
}
$q = trim((string)($_GET['q'] ?? ''));
$sort = (string)($_GET['sort'] ?? 'new');
if (!in_array($sort, ['new', 'popular', 'liked'], true)) {
    $sort = 'new';
}
$statusFilter = is_admin($user) ? trim((string)($_GET['status'] ?? '')) : '';

$videos = fetch_feed_videos([
    'category' => $category,
    'q' => $q,
    'sort' => $sort,
    'status' => $statusFilter,
], $user);

$isFiltered = ($category !== '' || $q !== '' || $statusFilter !== '');

// Для блока «Выбор редакции» берём самый просматриваемый открытый ролик
$featured = null;
if (!$isFiltered && $sort === 'new' && !empty($videos)) {
    foreach ($videos as $candidate) {
        if (($candidate['status'] ?? '') === 'active') {
            if ($featured === null || (int)$candidate['views'] > (int)$featured['views']) {
                $featured = $candidate;
            }
        }
    }
}

render_header($q !== '' ? 'Поиск: ' . $q : 'Лента архива', $user, 'home', $q);
?>

<section class="container page-section">
    <?php if ($featured !== null): ?>
        <?php
        $fId = (int)$featured['id'];
        $fThumb = video_thumb_url($featured);
        $fFrame = format_frame_no($fId);
        $fDur = format_duration((int)($featured['duration_sec'] ?? 0));
        ?>
        <div class="hero-feature">
            <div class="hero-feature-copy">
                <div class="hero-eyebrow mono">
                    <span class="eyebrow-dot"></span>
                    <span>Выбор редакции</span>
                    <span class="sep">·</span>
                    <span>Катушка <?= e($fFrame) ?></span>
                </div>
                <h1><?= e($featured['title']) ?></h1>
                <p class="hero-excerpt"><?= e(mb_strimwidth(str_replace(["\r", "\n"], ' ', (string)$featured['description']), 0, 175, '…', 'UTF-8')) ?></p>

                <div class="hero-meta-strip mono">
                    <span><?= e($featured['category']) ?></span>
                    <span class="sep">·</span>
                    <span><?= e($featured['author_name']) ?></span>
                    <?php if ($fDur !== '—'): ?>
                        <span class="sep">·</span>
                        <span><?= e($fDur) ?></span>
                    <?php endif; ?>
                    <span class="sep">·</span>
                    <span><?= e(format_views((int)$featured['views'])) ?></span>
                </div>

                <div class="hero-actions">
                    <a href="/watch.php?id=<?= $fId ?>" class="btn btn-primary"><?= ui_icon('play', 16) ?><span>Смотреть катушку</span></a>
                    <?php if ($user !== null): ?>
                        <a href="/upload.php" class="btn btn-outline">Загрузить ролик</a>
                    <?php else: ?>
                        <a href="/register.php" class="btn btn-outline">Стать автором</a>
                    <?php endif; ?>
                    <?php if (is_admin($user)): ?>
                        <a href="/admin.php" class="btn btn-ghost"><span>Журнал модерации</span><?= ui_icon('arrow-right', 16) ?></a>
                    <?php endif; ?>
                </div>
            </div>

            <a href="/watch.php?id=<?= $fId ?>" class="hero-feature-media" aria-label="<?= e($featured['title']) ?>">
                <div class="hero-poster-frame">
                    <?php if ($fThumb !== ''): ?>
                        <img src="<?= e($fThumb) ?>" alt="<?= e($featured['title']) ?>">
                    <?php else: ?>
                        <div class="thumb-placeholder"><span class="mono"><?= e($fFrame) ?></span></div>
                    <?php endif; ?>
                    <span class="hero-frame-tag mono"><?= e($fFrame) ?> · <?= e($fDur) ?></span>
                </div>
            </a>
        </div>
    <?php endif; ?>

    <!-- Вкладки разделов и сортировка -->
    <div class="feed-toolbar">
        <nav class="category-tabs" aria-label="Категории видео">
            <a href="/index.php<?= $sort !== 'new' ? '?sort=' . urlencode($sort) : '' ?>" class="cat-tab <?= $category === '' ? 'active' : '' ?>">Все</a>
            <?php foreach (CATEGORIES as $catKey => $catLabel): ?>
                <?php
                $qs = http_build_query(array_filter([
                    'category' => $catKey,
                    'q' => $q,
                    'sort' => $sort !== 'new' ? $sort : '',
                ]));
                ?>
                <a href="/index.php?<?= e($qs) ?>" class="cat-tab <?= $category === $catKey ? 'active' : '' ?>"><?= e($catLabel) ?></a>
            <?php endforeach; ?>
        </nav>

        <div class="sort-controls mono">
            <?php
            $sortOptions = [
                'new' => 'Новые',
                'popular' => 'Популярные',
                'liked' => 'По лайкам',
            ];
            foreach ($sortOptions as $sKey => $sLabel):
                $qs = http_build_query(array_filter([
                    'category' => $category,
                    'q' => $q,
                    'sort' => $sKey,
                    'status' => $statusFilter,
                ]));
            ?>
                <a href="/index.php?<?= e($qs) ?>" class="sort-chip <?= $sort === $sKey ? 'active' : '' ?>"><?= e($sLabel) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if ($isFiltered): ?>
        <div class="filter-summary mono">
            <span>
                Записей: <strong><?= count($videos) ?></strong>
                <?php if ($q !== ''): ?> · Поиск «<strong><?= e($q) ?></strong>»<?php endif; ?>
                <?php if ($category !== ''): ?> · Раздел: <strong><?= e($category) ?></strong><?php endif; ?>
            </span>
            <a href="/index.php" class="clear-link"><span>Сбросить фильтр</span><?= ui_icon('x', 16) ?></a>
        </div>
    <?php endif; ?>

    <?php if (empty($videos)): ?>
        <div class="empty-state paper-box">
            <div class="empty-code mono">Пусто</div>
            <h2>Катушки не найдены</h2>
            <p class="muted">Попробуйте изменить поисковый запрос или выбрать другой раздел каталога</p>
            <a href="/index.php" class="btn btn-primary">Показать весь архив</a>
        </div>
    <?php else: ?>
        <div class="catalog-head">
            <h2 class="section-title">Каталог архива</h2>
            <span class="mono muted small"><?= count($videos) ?> <?= e(ru_plural(count($videos), 'запись', 'записи', 'записей')) ?></span>
        </div>
        <div class="video-grid">
            <?php foreach ($videos as $video): ?>
                <?php render_video_card($video, $user); ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php render_footer(); ?>
