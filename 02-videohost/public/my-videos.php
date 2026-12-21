<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/auth.php';
require_once dirname(__DIR__) . '/src/videos.php';
require_once dirname(__DIR__) . '/src/layout.php';

$user = require_login('Войдите в аккаунт, чтобы просматривать свои ролики.');
$videos = fetch_user_videos((int)$user['id']);

render_header('Мои ролики', $user, 'my');
?>

<section class="container page-section">
    <div class="page-head">
        <div>
            <div class="hero-eyebrow mono">
                <span class="eyebrow-dot"></span>
                <span>Личный каталог</span>
            </div>
            <h1>Мои ролики</h1>
            <p class="muted">Ваши загруженные катушки, показатели просмотров и статусы допуска редакции</p>
        </div>
        <a href="/upload.php" class="btn btn-primary"><?= ui_icon('plus', 16) ?><span>Загрузить ролик</span></a>
    </div>

    <?php if (empty($videos)): ?>
        <div class="empty-state paper-box">
            <div class="empty-code mono">Нет записей</div>
            <h2>Вы ещё не загрузили ни одного ролика</h2>
            <p class="muted">Добавьте первую запись в архив — она сразу появится здесь и в общей ленте</p>
            <a href="/upload.php" class="btn btn-primary">Загрузить видео</a>
        </div>
    <?php else: ?>
        <div class="table-wrap paper-box">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Кадр</th>
                        <th>Название</th>
                        <th>Раздел</th>
                        <th>Статус</th>
                        <th>Показатели</th>
                        <th>Дата</th>
                        <th class="text-right">Действия</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($videos as $v): ?>
                        <?php
                        $vid = (int)$v['id'];
                        $badge = status_badge_meta((string)$v['status']);
                        $thumb = video_thumb_url($v);
                        $frameNo = format_frame_no($vid);
                        ?>
                        <tr id="video-row-<?= $vid ?>">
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
                                            <?= empty($v['video_file']) ? 'Архив' : e(format_filesize((int)$v['file_size'])) ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="cat-label mono"><?= e($v['category']) ?></span></td>
                            <td>
                                <span class="status-stamp <?= e($badge['class']) ?>"><?= e($badge['short']) ?></span>
                                <?php if (!empty($v['restriction_reason'])): ?>
                                    <div class="muted tiny reason-preview"><?= e($v['restriction_reason']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="mono tiny stats-cell">
                                <span class="stat-line" title="Просмотры"><?= ui_icon('eye', 16) ?><span><?= (int)$v['views'] ?></span></span>
                                <span class="stat-line" title="Оценки">
                                    <span class="stat-pair"><?= ui_icon('thumbs-up', 16) ?><span><?= (int)$v['likes_count'] ?></span></span>
                                    <span class="stat-sep">/</span>
                                    <span class="stat-pair"><?= ui_icon('thumbs-down', 16) ?><span><?= (int)$v['dislikes_count'] ?></span></span>
                                </span>
                                <span class="stat-line" title="Комментарии"><?= ui_icon('message-square', 16) ?><span><?= (int)$v['comments_count'] ?></span></span>
                            </td>
                            <td class="mono tiny muted" style="white-space: nowrap;"><?= e(format_date_ru((string)$v['created_at'])) ?></td>
                            <td class="text-right">
                                <div class="row-actions">
                                    <a href="/watch.php?id=<?= $vid ?>" class="btn btn-outline btn-xs">Смотреть</a>
                                    <button
                                        type="button"
                                        class="btn btn-danger-outline btn-xs js-delete-video"
                                        data-video-id="<?= $vid ?>"
                                        data-remove-row="#video-row-<?= $vid ?>"
                                    >Удалить</button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<?php render_footer(); ?>
