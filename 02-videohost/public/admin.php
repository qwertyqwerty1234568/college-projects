<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/auth.php';
require_once dirname(__DIR__) . '/src/videos.php';
require_once dirname(__DIR__) . '/src/layout.php';

$admin = require_admin();

$statusFilter = trim((string)($_GET['status'] ?? ''));
if ($statusFilter !== '' && !isset(RESTRICTION_STATUSES[$statusFilter])) {
    $statusFilter = '';
}
$categoryFilter = trim((string)($_GET['category'] ?? ''));
if ($categoryFilter !== '' && !isset(CATEGORIES[$categoryFilter])) {
    $categoryFilter = '';
}
$q = trim((string)($_GET['q'] ?? ''));

$stats = fetch_admin_stats();
$videos = fetch_admin_videos([
    'status' => $statusFilter,
    'category' => $categoryFilter,
    'q' => $q,
]);
$recentComments = fetch_recent_comments(12);

render_header('Архив и модерация', $admin, 'admin');
?>

<section class="container page-section">
    <div class="page-head">
        <div>
            <div class="hero-eyebrow mono">
                <span class="eyebrow-dot"></span>
                <span>Журнал редакции</span>
            </div>
            <h1>Архив и модерация</h1>
            <p class="muted">Единый реестр всех катушек, допуски к показу, возрастные отметки и удаление материалов</p>
        </div>
        <div class="head-actions">
            <a href="/upload.php" class="btn btn-primary btn-sm"><?= ui_icon('plus', 16) ?><span>Загрузить</span></a>
            <a href="/index.php" class="btn btn-outline btn-sm">К ленте</a>
        </div>
    </div>

    <!-- Сводка по роликам -->
    <div class="metric-strip">
        <div class="metric-cell">
            <span class="metric-label mono">Всего катушек</span>
            <strong class="metric-value mono" id="kpiTotalVideos"><?= $stats['total_videos'] ?></strong>
            <span class="metric-note"><?= e(format_views($stats['total_views'])) ?></span>
        </div>
        <div class="metric-cell is-green">
            <span class="metric-label mono">Допущено</span>
            <strong class="metric-value mono" id="kpiActiveVideos"><?= $stats['active_videos'] ?></strong>
            <span class="metric-note">Открыты всем</span>
        </div>
        <div class="metric-cell is-accent">
            <span class="metric-label mono">С ограничением</span>
            <strong class="metric-value mono" id="kpiRestrictedVideos"><?= $stats['restricted_videos'] ?></strong>
            <span class="metric-note mono" id="kpiRestrictedBreakdown">18+: <?= $stats['age18_videos'] ?> · Скрыто: <?= $stats['hidden_videos'] ?> · Блок: <?= $stats['blocked_videos'] ?></span>
        </div>
        <div class="metric-cell">
            <span class="metric-label mono">Авторы и отзывы</span>
            <strong class="metric-value mono"><?= $stats['total_users'] ?></strong>
            <span class="metric-note">Комментариев: <?= $stats['total_comments'] ?></span>
        </div>
    </div>

    <!-- Фильтры -->
    <form method="get" action="/admin.php" class="admin-filters paper-box">
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Название, автор, логин или причина">
        <select name="status">
            <option value="">Все статусы</option>
            <?php foreach (RESTRICTION_STATUSES as $stKey => $stMeta): ?>
                <option value="<?= e($stKey) ?>" <?= $statusFilter === $stKey ? 'selected' : '' ?>><?= e($stMeta['label']) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="category">
            <option value="">Все разделы</option>
            <?php foreach (CATEGORIES as $catKey => $catLabel): ?>
                <option value="<?= e($catKey) ?>" <?= $categoryFilter === $catKey ? 'selected' : '' ?>><?= e($catLabel) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-primary btn-sm">Применить</button>
        <?php if ($q !== '' || $statusFilter !== '' || $categoryFilter !== ''): ?>
            <a href="/admin.php" class="btn btn-outline btn-sm">Сброс</a>
        <?php endif; ?>
    </form>

    <!-- Таблица роликов -->
    <div class="section-heading">
        <h2>Реестр катушек <span class="count-pill mono"><?= count($videos) ?></span></h2>
    </div>
    <div class="table-wrap paper-box">
        <table class="data-table admin-table">
            <thead>
                <tr>
                    <th>Кадр</th>
                    <th>Материал и автор</th>
                    <th>Раздел</th>
                    <th>Показатели</th>
                    <th>Статус и основание</th>
                    <th>Дата</th>
                    <th class="text-right">Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($videos)): ?>
                    <tr>
                        <td colspan="7" class="text-center muted" style="padding: 36px;">Записей по выбранным фильтрам нет.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($videos as $v): ?>
                        <?php
                        $vid = (int)$v['id'];
                        $badge = status_badge_meta((string)$v['status']);
                        $thumb = video_thumb_url($v);
                        $frameNo = format_frame_no($vid);
                        ?>
                        <tr id="admin-video-row-<?= $vid ?>">
                            <td class="mono small muted" style="white-space: nowrap;"><?= e($frameNo) ?></td>
                            <td>
                                <div class="table-video-cell">
                                    <a href="/watch.php?id=<?= $vid ?>" class="table-thumb">
                                        <?php if ($thumb !== ''): ?>
                                            <img src="<?= e($thumb) ?>" alt="<?= e($v['title']) ?>">
                                        <?php else: ?>
                                            <span class="mini-play mono"><?= e($frameNo) ?></span>
                                        <?php endif; ?>
                                    </a>
                                    <div>
                                        <a href="/watch.php?id=<?= $vid ?>" class="table-title"><?= e($v['title']) ?></a>
                                        <div class="mono muted tiny">
                                            <?= e($v['author_name']) ?> (@<?= e($v['author_username']) ?>)
                                            · <?= empty($v['video_file']) ? 'Архив' : e(format_filesize((int)$v['file_size'])) ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="cat-label mono"><?= e($v['category']) ?></span></td>
                            <td class="mono tiny stats-cell">
                                <span class="stat-line" title="Просмотры"><?= ui_icon('eye', 16) ?><span><?= (int)$v['views'] ?></span></span>
                                <span class="stat-line" title="Оценки">
                                    <span class="stat-pair"><?= ui_icon('thumbs-up', 16) ?><span><?= (int)$v['likes_count'] ?></span></span>
                                    <span class="stat-sep">/</span>
                                    <span class="stat-pair"><?= ui_icon('thumbs-down', 16) ?><span><?= (int)$v['dislikes_count'] ?></span></span>
                                </span>
                                <span class="stat-line" title="Комментарии"><?= ui_icon('message-square', 16) ?><span><?= (int)$v['comments_count'] ?></span></span>
                            </td>
                            <td>
                                <span class="status-stamp <?= e($badge['class']) ?>" id="status-badge-<?= $vid ?>"><?= e($badge['short']) ?></span>
                                <div class="muted tiny reason-preview" id="status-reason-<?= $vid ?>">
                                    <?= $v['restriction_reason'] !== '' ? e($v['restriction_reason']) : '' ?>
                                </div>
                            </td>
                            <td class="mono tiny muted" style="white-space: nowrap;"><?= e(format_date_ru((string)$v['created_at'])) ?></td>
                            <td class="text-right">
                                <div class="row-actions">
                                    <button
                                        type="button"
                                        class="btn btn-outline-accent btn-xs js-open-restrict"
                                        data-video-id="<?= $vid ?>"
                                        data-title="<?= e($v['title']) ?>"
                                        data-status="<?= e($v['status']) ?>"
                                        data-reason="<?= e($v['restriction_reason']) ?>"
                                    >Статус</button>
                                    <a href="/watch.php?id=<?= $vid ?>" class="btn btn-outline btn-xs">Открыть</a>
                                    <button
                                        type="button"
                                        class="btn btn-danger-outline btn-xs js-delete-video"
                                        data-video-id="<?= $vid ?>"
                                        data-remove-row="#admin-video-row-<?= $vid ?>"
                                    >Удалить</button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Последние комментарии -->
    <div class="section-heading" style="margin-top: 32px;">
        <h2>Лента комментариев <span class="count-pill mono"><?= count($recentComments) ?></span></h2>
    </div>
    <div class="paper-box comments-mod-list">
        <?php if (empty($recentComments)): ?>
            <p class="muted" style="padding: 20px;">Комментариев пока нет.</p>
        <?php else: ?>
            <?php foreach ($recentComments as $c): ?>
                <div class="mod-comment-row" id="mod-comment-<?= (int)$c['id'] ?>">
                    <div class="mod-comment-main">
                        <div class="comment-meta">
                            <strong><?= e($c['author_name']) ?></strong>
                            <?php if (($c['author_role'] ?? '') === 'admin'): ?>
                                <span class="role-tag role-admin">Редактор</span>
                            <?php endif; ?>
                            <span class="muted tiny inline-ref"><?= ui_icon('arrow-right', 16) ?><a href="/watch.php?id=<?= (int)$c['video_id'] ?>"><?= e($c['video_title']) ?></a></span>
                            <span class="mono muted tiny">· <?= e(time_ago_ru((string)$c['created_at'])) ?></span>
                        </div>
                        <p class="comment-body"><?= e((string)$c['body']) ?></p>
                    </div>
                    <button
                        type="button"
                        class="btn btn-danger-outline btn-xs js-delete-comment"
                        data-comment-id="<?= (int)$c['id'] ?>"
                        data-remove-row="#mod-comment-<?= (int)$c['id'] ?>"
                    >Удалить</button>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<!-- Модальное окно смены статуса -->
<div class="modal-backdrop" id="restrictModal" hidden>
    <div class="modal-dialog" role="dialog" aria-modal="true" aria-labelledby="restrictModalTitle">
        <button type="button" class="modal-close" data-close-modal="restrictModal" aria-label="Закрыть"><?= ui_icon('x', 16) ?></button>
        <div class="modal-kicker">Решение модератора</div>
        <h2 id="restrictModalTitle">Ограничения и допуск</h2>
        <p class="muted small" id="restrictVideoTitle"></p>

        <form id="restrictForm" class="modal-form">
            <input type="hidden" name="video_id" id="restrictVideoId">
            <div class="form-group">
                <label for="restrictStatus">Статус доступности</label>
                <select name="status" id="restrictStatus" required>
                    <?php foreach (RESTRICTION_STATUSES as $stKey => $stMeta): ?>
                        <option value="<?= e($stKey) ?>"><?= e($stMeta['label']) ?> — <?= e($stMeta['description']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="restrictReason">Причина или примечание (видно автору/зрителям)</label>
                <textarea name="reason" id="restrictReason" rows="3" maxlength="500" placeholder="Например: возрастная маркировка 18+, черновой звук, нарушение правил"></textarea>
            </div>
            <div class="modal-actions">
                <button type="button" class="btn btn-outline" data-close-modal="restrictModal">Отмена</button>
                <button type="submit" class="btn btn-primary" id="restrictSaveBtn">Сохранить решение</button>
            </div>
        </form>
    </div>
</div>

<?php render_footer(); ?>
