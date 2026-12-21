<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/auth.php';
require_once dirname(__DIR__) . '/src/videos.php';
require_once dirname(__DIR__) . '/src/layout.php';

$user = current_user();
$videoId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($videoId <= 0) {
    flash_set('warning', 'Укажите корректный идентификатор катушки.');
    redirect('/index.php');
}

$video = fetch_video_by_id($videoId, $user);
if ($video === null) {
    http_response_code(404);
    render_header('Запись не найдена', $user, '');
    echo '<section class="container page-section"><div class="empty-state paper-box">';
    echo '<div class="empty-code mono">404</div><h1>Запись не найдена</h1>';
    echo '<p class="muted">Возможно, ролик был удалён автором или редакцией.</p>';
    echo '<a href="/index.php" class="btn btn-primary">Вернуться в ленту</a></div></section>';
    render_footer();
    exit;
}

$status = (string)$video['status'];
$badge = status_badge_meta($status);
$isAdmin = is_admin($user);
$isOwner = ($user !== null && (int)$user['id'] === (int)$video['user_id']);

// Скрытые ролики видят только автор и администратор
if ($status === 'hidden' && !$isAdmin && !$isOwner) {
    http_response_code(403);
    render_header('Доступ закрыт', $user, '');
    echo '<section class="container page-section"><div class="empty-state paper-box">';
    echo '<div class="empty-code mono">403 · Скрыто</div><h1>Ролик скрыт из архива</h1>';
    echo '<p class="muted">Этот материал сейчас доступен только автору и редактору площадки</p>';
    echo '<a href="/index.php" class="btn btn-primary">Вернуться в ленту</a></div></section>';
    render_footer();
    exit;
}

// Просмотр считаем только если ролик доступен к показу
if ($status !== 'blocked' || $isAdmin) {
    increment_views($videoId);
    $video['views']++;
}

$comments = fetch_comments($videoId);
$related = fetch_related_videos($videoId, (string)$video['category'], $user, 6);
$thumbUrl = video_thumb_url($video);
$streamUrl = video_stream_url($video);
$hasRealFile = !empty($video['video_file']);
$canPlay = can_stream_video($video, $user);
$frameNo = format_frame_no($videoId);
$duration = format_duration((int)($video['duration_sec'] ?? 0));

render_header($video['title'], $user, '');
?>

<section class="container page-section watch-layout">
    <div class="watch-primary">
        <!-- Плеер -->
        <div class="cinema-frame">
            <div class="cinema-bar mono">
                <span>Катушка <?= e($frameNo) ?> · <?= e((string)$video['category']) ?></span>
                <span><?= $hasRealFile ? e(strtoupper(pathinfo((string)$video['video_file'], PATHINFO_EXTENSION))) . ' · ' . e(format_filesize((int)$video['file_size'])) : 'Архивный постер · ' . e($duration) ?></span>
            </div>

            <div class="player-stage <?= $status === 'age_18' ? 'has-age-gate' : '' ?>" id="playerStage">
                <?php if (!$canPlay && $status === 'blocked'): ?>
                    <div class="blocked-screen">
                        <div class="blocked-stamp mono">Заблокировано</div>
                        <h2>Воспроизведение ограничено редакцией</h2>
                        <p class="blocked-reason">
                            <?= $video['restriction_reason'] !== '' ? e($video['restriction_reason']) : 'Показ данного материала закрыт за нарушение правил архива' ?>
                        </p>
                        <?php if (!empty($video['restricted_at'])): ?>
                            <span class="mono small muted-light">Дата решения: <?= e(format_date_ru((string)$video['restricted_at'])) ?></span>
                        <?php endif; ?>
                        <a href="/index.php" class="btn btn-outline-light">Вернуться к ленте</a>
                    </div>
                <?php else: ?>
                    <?php if ($hasRealFile): ?>
                        <video
                            id="videoPlayer"
                            class="video-element"
                            controls
                            preload="metadata"
                            <?= $thumbUrl !== '' ? 'poster="' . e($thumbUrl) . '"' : '' ?>
                        >
                            <source src="<?= e($streamUrl) ?>" type="<?= e($video['video_mime'] ?: 'video/mp4') ?>">
                            Ваш браузер не поддерживает воспроизведение видео
                        </video>
                    <?php else: ?>
                        <div class="demo-player" <?= $thumbUrl !== '' ? 'style="background-image: linear-gradient(180deg, rgba(20,19,18,.38), rgba(20,19,18,.88)), url(\'' . e($thumbUrl) . '\');"' : '' ?>>
                            <div class="demo-player-card">
                                <span class="demo-tag mono">Архивная запись · <?= e($frameNo) ?></span>
                                <h3><?= e($video['title']) ?></h3>
                                <p>Это демонстрационная карточка без загруженного MP4/WebM файла. Загрузите свой ролик, чтобы проверить потоковое воспроизведение с перемоткой (HTTP 206 Byte Range).</p>
                                <div class="demo-player-actions">
                                    <?php if ($user !== null): ?>
                                        <a href="/upload.php" class="btn btn-primary btn-sm">Загрузить видеофайл</a>
                                    <?php else: ?>
                                        <a href="/login.php" class="btn btn-primary btn-sm">Войти и загрузить видео</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($status === 'age_18'): ?>
                        <div class="age-gate-overlay" id="ageGateOverlay">
                            <div class="age-gate-card">
                                <div class="age-stamp mono">18+</div>
                                <h2>Возрастное ограничение</h2>
                                <p>Ролик отмечен редакцией как материал для взрослой аудитории (18+).</p>
                                <?php if ($video['restriction_reason'] !== ''): ?>
                                    <p class="age-reason"><?= e($video['restriction_reason']) ?></p>
                                <?php endif; ?>
                                <div class="age-actions">
                                    <button type="button" class="btn btn-primary" id="confirmAgeBtn">Мне есть 18 лет — смотреть</button>
                                    <a href="/index.php" class="btn btn-outline">Назад к ленте</a>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Баннер статуса модерации -->
        <?php if ($status !== 'active'): ?>
            <div class="restriction-banner <?= e($badge['class']) ?>">
                <div>
                    <strong class="mono">Статус: <?= e($badge['short']) ?></strong>
                    <?php if ($video['restriction_reason'] !== ''): ?>
                        <p><?= e($video['restriction_reason']) ?></p>
                    <?php else: ?>
                        <p><?= e($badge['description']) ?></p>
                    <?php endif; ?>
                    <?php if ($isAdmin && !empty($video['restricted_by_name'])): ?>
                        <span class="mono small">Модератор: <?= e($video['restricted_by_name']) ?><?= !empty($video['restricted_at']) ? ' · ' . e(format_date_ru((string)$video['restricted_at'])) : '' ?></span>
                    <?php endif; ?>
                </div>
                <?php if ($isAdmin): ?>
                    <a href="/admin.php?q=<?= urlencode((string)$video['title']) ?>" class="btn btn-sm btn-outline">В журнал</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Заголовок и действия -->
        <div class="watch-header paper-box">
            <div class="watch-title-row">
                <h1><?= e($video['title']) ?></h1>
                <span class="cat-label mono"><?= e($video['category']) ?></span>
            </div>

            <div class="watch-meta-bar">
                <div class="watch-author">
                    <span class="avatar" style="background: <?= e($video['author_color']) ?>">
                        <?= e(user_initials((string)$video['author_name'])) ?>
                    </span>
                    <div>
                        <div class="author-line">
                            <strong><?= e($video['author_name']) ?></strong>
                            <?php if (($video['author_role'] ?? '') === 'admin'): ?>
                                <span class="role-tag role-admin">Редактор</span>
                            <?php endif; ?>
                        </div>
                        <div class="mono muted small">
                            <?= e(format_views($video['views'])) ?> · <?= e(format_date_ru((string)$video['created_at'])) ?>
                            <?php if ((int)$video['file_size'] > 0): ?>
                                · <?= e(format_filesize((int)$video['file_size'])) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="watch-actions">
                    <div class="reaction-group" data-video-id="<?= $videoId ?>">
                        <button
                            type="button"
                            class="reaction-btn js-react-btn <?= $video['user_reaction'] === 1 ? 'active-like' : '' ?>"
                            data-reaction="1"
                            <?= ($status === 'blocked' && !$isAdmin) ? 'disabled' : '' ?>
                            title="Нравится"
                        >
                            <?= ui_icon('thumbs-up', 16) ?>
                            <span class="mono" id="likesCount"><?= (int)$video['likes_count'] ?></span>
                        </button>
                        <button
                            type="button"
                            class="reaction-btn js-react-btn <?= $video['user_reaction'] === -1 ? 'active-dislike' : '' ?>"
                            data-reaction="-1"
                            <?= ($status === 'blocked' && !$isAdmin) ? 'disabled' : '' ?>
                            title="Не нравится"
                        >
                            <?= ui_icon('thumbs-down', 16) ?>
                            <span class="mono" id="dislikesCount"><?= (int)$video['dislikes_count'] ?></span>
                        </button>
                    </div>

                    <?php if (can_manage_video($video, $user)): ?>
                        <button
                            type="button"
                            class="btn btn-danger-outline btn-sm js-delete-video"
                            data-video-id="<?= $videoId ?>"
                            data-redirect="/index.php"
                        >
                            Удалить
                        </button>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (trim((string)$video['description']) !== ''): ?>
                <div class="watch-description">
                    <?= nl2br(e((string)$video['description'])) ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Комментарии -->
        <section class="comments-section paper-box" id="commentsSection">
            <div class="section-heading">
                <h2>Отзывы и заметки <span class="count-pill mono" id="commentsCount"><?= count($comments) ?></span></h2>
            </div>

            <?php if ($user !== null): ?>
                <?php if ($status === 'blocked' && !$isAdmin): ?>
                    <div class="inline-notice muted">Комментирование заблокированной катушки отключено.</div>
                <?php else: ?>
                    <form class="comment-form" id="commentForm" data-video-id="<?= $videoId ?>">
                        <span class="avatar avatar-sm" style="background: <?= e($user['avatar_color']) ?>">
                            <?= e(user_initials($user['display_name'])) ?>
                        </span>
                        <div class="comment-input-wrap">
                            <textarea name="body" id="commentBody" rows="2" maxlength="1500" placeholder="Оставьте отзыв о съёмке, звуке или монтаже" required></textarea>
                            <div class="comment-form-actions">
                                <span class="mono muted tiny">HTML-теги экранируются автоматически</span>
                                <button type="submit" class="btn btn-primary btn-sm" id="commentSubmitBtn">Опубликовать</button>
                            </div>
                        </div>
                    </form>
                <?php endif; ?>
            <?php else: ?>
                <div class="guest-comment-cta">
                    <p>Хотите оставить отзыв или обсудить работу автора?</p>
                    <button type="button" class="btn btn-primary btn-sm js-auth-prompt" data-reason="Авторизуйтесь, чтобы оставлять комментарии и ставить реакции.">
                        Войти и написать
                    </button>
                </div>
            <?php endif; ?>

            <div class="comments-list" id="commentsList">
                <?php if (empty($comments)): ?>
                    <p class="muted empty-comments" id="emptyCommentsHint">Комментариев пока нет</p>
                <?php else: ?>
                    <?php foreach ($comments as $c): ?>
                        <?php $canDel = ($isAdmin || ($user !== null && (int)$user['id'] === (int)$c['user_id'])); ?>
                        <article class="comment-item" id="comment-<?= (int)$c['id'] ?>">
                            <span class="avatar avatar-sm" style="background: <?= e($c['author_color']) ?>">
                                <?= e(user_initials((string)$c['author_name'])) ?>
                            </span>
                            <div class="comment-content">
                                <div class="comment-meta">
                                    <strong><?= e($c['author_name']) ?></strong>
                                    <?php if (($c['author_role'] ?? '') === 'admin'): ?>
                                        <span class="role-tag role-admin">Редактор</span>
                                    <?php endif; ?>
                                    <span class="mono muted tiny"><?= e(time_ago_ru((string)$c['created_at'])) ?></span>
                                    <?php if ($canDel): ?>
                                        <button
                                            type="button"
                                            class="comment-delete-btn js-delete-comment"
                                            data-comment-id="<?= (int)$c['id'] ?>"
                                            title="Удалить комментарий"
                                        >Удалить</button>
                                    <?php endif; ?>
                                </div>
                                <div class="comment-body"><?= nl2br(e((string)$c['body'])) ?></div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <!-- Похожие ролики -->
    <aside class="watch-sidebar">
        <div class="sidebar-head">
            <h3 class="sidebar-title">Далее в архиве</h3>
            <span class="mono tiny muted"><?= count($related) ?></span>
        </div>
        <div class="related-list">
            <?php if (empty($related)): ?>
                <p class="muted small">Других доступных катушек пока нет.</p>
            <?php else: ?>
                <?php foreach ($related as $rv): ?>
                    <?php
                    $rThumb = video_thumb_url($rv);
                    $rBadge = status_badge_meta((string)$rv['status']);
                    $rFrame = format_frame_no((int)$rv['id']);
                    ?>
                    <a href="/watch.php?id=<?= (int)$rv['id'] ?>" class="related-card">
                        <div class="related-thumb">
                            <?php if ($rThumb !== ''): ?>
                                <img src="<?= e($rThumb) ?>" alt="<?= e($rv['title']) ?>" loading="lazy">
                            <?php endif; ?>
                            <?php if ((string)$rv['status'] !== 'active'): ?>
                                <span class="status-stamp overlay-stamp tiny-stamp <?= e($rBadge['class']) ?>"><?= e($rBadge['short']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="related-info">
                            <span class="mono tiny muted"><?= e($rFrame) ?> · <?= e($rv['category']) ?></span>
                            <h4><?= e($rv['title']) ?></h4>
                            <span class="muted tiny"><?= e($rv['author_name']) ?> · <?= (int)$rv['views'] ?> просм.</span>
                        </div>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </aside>
</section>

<?php render_footer(); ?>
