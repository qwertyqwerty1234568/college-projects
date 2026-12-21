<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

// Ролики для главной ленты с учётом прав и фильтров
function fetch_feed_videos(array $filters, ?array $user): array
{
    $where = [];
    $params = [];

    // Видимость по ролям
    if (is_admin($user)) {
        // Админ видит все статусы, но может фильтровать по конкретному
        if (!empty($filters['status']) && isset(RESTRICTION_STATUSES[$filters['status']])) {
            $where[] = 'v.status = :status';
            $params[':status'] = $filters['status'];
        }
    } elseif ($user !== null) {
        $where[] = "(v.status IN ('active', 'age_18') OR (v.status = 'hidden' AND v.user_id = :viewer_id))";
        $params[':viewer_id'] = (int)$user['id'];
    } else {
        $where[] = "v.status IN ('active', 'age_18')";
    }

    if (!empty($filters['category']) && isset(CATEGORIES[$filters['category']])) {
        $where[] = 'v.category = :category';
        $params[':category'] = $filters['category'];
    }

    if (!empty($filters['q'])) {
        $where[] = '(v.title LIKE :q OR v.description LIKE :q2 OR u.display_name LIKE :q3)';
        $term = '%' . trim((string)$filters['q']) . '%';
        $params[':q'] = $term;
        $params[':q2'] = $term;
        $params[':q3'] = $term;
    }

    $sort = $filters['sort'] ?? 'new';
    $orderBy = match ($sort) {
        'popular' => 'v.views DESC, v.created_at DESC',
        'liked' => 'likes_count DESC, v.views DESC',
        default => 'v.created_at DESC, v.id DESC',
    };

    $sql = "
        SELECT v.*,
               u.username AS author_username,
               u.display_name AS author_name,
               u.role AS author_role,
               u.avatar_color AS author_color,
               COALESCE((SELECT COUNT(*) FROM video_reactions r WHERE r.video_id = v.id AND r.reaction = 1), 0) AS likes_count,
               COALESCE((SELECT COUNT(*) FROM video_reactions r WHERE r.video_id = v.id AND r.reaction = -1), 0) AS dislikes_count,
               COALESCE((SELECT COUNT(*) FROM comments c WHERE c.video_id = v.id), 0) AS comments_count
        FROM videos v
        JOIN users u ON u.id = v.user_id
    ";
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY ' . $orderBy;

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Один ролик со счётчиками и реакцией текущего пользователя
function fetch_video_by_id(int $id, ?array $user = null): ?array
{
    $stmt = db()->prepare("
        SELECT v.*,
               u.username AS author_username,
               u.display_name AS author_name,
               u.role AS author_role,
               u.avatar_color AS author_color,
               m.display_name AS restricted_by_name,
               COALESCE((SELECT COUNT(*) FROM video_reactions r WHERE r.video_id = v.id AND r.reaction = 1), 0) AS likes_count,
               COALESCE((SELECT COUNT(*) FROM video_reactions r WHERE r.video_id = v.id AND r.reaction = -1), 0) AS dislikes_count,
               COALESCE((SELECT COUNT(*) FROM comments c WHERE c.video_id = v.id), 0) AS comments_count
        FROM videos v
        JOIN users u ON u.id = v.user_id
        LEFT JOIN users m ON m.id = v.restricted_by
        WHERE v.id = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $id]);
    $video = $stmt->fetch();
    if (!$video) {
        return null;
    }

    $video['id'] = (int)$video['id'];
    $video['user_id'] = (int)$video['user_id'];
    $video['views'] = (int)$video['views'];
    $video['likes_count'] = (int)$video['likes_count'];
    $video['dislikes_count'] = (int)$video['dislikes_count'];
    $video['comments_count'] = (int)$video['comments_count'];
    $video['user_reaction'] = 0;

    if ($user !== null) {
        $rs = db()->prepare('SELECT reaction FROM video_reactions WHERE video_id = :v AND user_id = :u LIMIT 1');
        $rs->execute([':v' => $video['id'], ':u' => (int)$user['id']]);
        $val = $rs->fetchColumn();
        if ($val !== false) {
            $video['user_reaction'] = (int)$val;
        }
    }

    return $video;
}

// Похожие ролики в боковой колонке на странице просмотра
function fetch_related_videos(int $videoId, string $category, ?array $user, int $limit = 6): array
{
    $params = [':id' => $videoId, ':cat' => $category];
    if (is_admin($user)) {
        $vis = '1=1';
    } elseif ($user !== null) {
        $vis = "(v.status IN ('active', 'age_18') OR (v.status = 'hidden' AND v.user_id = :viewer_id))";
        $params[':viewer_id'] = (int)$user['id'];
    } else {
        $vis = "v.status IN ('active', 'age_18')";
    }

    $sql = "
        SELECT v.*,
               u.display_name AS author_name,
               u.avatar_color AS author_color,
               COALESCE((SELECT COUNT(*) FROM video_reactions r WHERE r.video_id = v.id AND r.reaction = 1), 0) AS likes_count
        FROM videos v
        JOIN users u ON u.id = v.user_id
        WHERE v.id != :id AND {$vis}
        ORDER BY (CASE WHEN v.category = :cat THEN 0 ELSE 1 END), v.views DESC, v.created_at DESC
        LIMIT " . max(1, (int)$limit);

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Все ролики автора (включая скрытые и заблокированные)
function fetch_user_videos(int $userId): array
{
    $stmt = db()->prepare("
        SELECT v.*,
               u.display_name AS author_name,
               u.avatar_color AS author_color,
               COALESCE((SELECT COUNT(*) FROM video_reactions r WHERE r.video_id = v.id AND r.reaction = 1), 0) AS likes_count,
               COALESCE((SELECT COUNT(*) FROM video_reactions r WHERE r.video_id = v.id AND r.reaction = -1), 0) AS dislikes_count,
               COALESCE((SELECT COUNT(*) FROM comments c WHERE c.video_id = v.id), 0) AS comments_count
        FROM videos v
        JOIN users u ON u.id = v.user_id
        WHERE v.user_id = :uid
        ORDER BY v.created_at DESC, v.id DESC
    ");
    $stmt->execute([':uid' => $userId]);
    return $stmt->fetchAll();
}

// Список роликов для таблицы модерации в админ-панели
function fetch_admin_videos(array $filters): array
{
    $where = [];
    $params = [];

    if (!empty($filters['status']) && isset(RESTRICTION_STATUSES[$filters['status']])) {
        $where[] = 'v.status = :status';
        $params[':status'] = $filters['status'];
    }
    if (!empty($filters['category']) && isset(CATEGORIES[$filters['category']])) {
        $where[] = 'v.category = :category';
        $params[':category'] = $filters['category'];
    }
    if (!empty($filters['q'])) {
        $where[] = '(v.title LIKE :q OR u.display_name LIKE :q2 OR u.username LIKE :q3 OR v.restriction_reason LIKE :q4)';
        $term = '%' . trim((string)$filters['q']) . '%';
        $params[':q'] = $term;
        $params[':q2'] = $term;
        $params[':q3'] = $term;
        $params[':q4'] = $term;
    }

    $sql = "
        SELECT v.*,
               u.username AS author_username,
               u.display_name AS author_name,
               u.role AS author_role,
               u.avatar_color AS author_color,
               m.display_name AS restricted_by_name,
               COALESCE((SELECT COUNT(*) FROM video_reactions r WHERE r.video_id = v.id AND r.reaction = 1), 0) AS likes_count,
               COALESCE((SELECT COUNT(*) FROM video_reactions r WHERE r.video_id = v.id AND r.reaction = -1), 0) AS dislikes_count,
               COALESCE((SELECT COUNT(*) FROM comments c WHERE c.video_id = v.id), 0) AS comments_count
        FROM videos v
        JOIN users u ON u.id = v.user_id
        LEFT JOIN users m ON m.id = v.restricted_by
    ";
    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY v.created_at DESC, v.id DESC';

    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// Сводная статистика для админ-панели
function fetch_admin_stats(): array
{
    $pdo = db();
    $row = $pdo->query("
        SELECT
            COUNT(*) AS total_videos,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_videos,
            SUM(CASE WHEN status = 'age_18' THEN 1 ELSE 0 END) AS age18_videos,
            SUM(CASE WHEN status = 'hidden' THEN 1 ELSE 0 END) AS hidden_videos,
            SUM(CASE WHEN status = 'blocked' THEN 1 ELSE 0 END) AS blocked_videos,
            SUM(CASE WHEN status != 'active' THEN 1 ELSE 0 END) AS restricted_videos,
            COALESCE(SUM(views), 0) AS total_views
        FROM videos
    ")->fetch() ?: [];

    return [
        'total_videos' => (int)($row['total_videos'] ?? 0),
        'active_videos' => (int)($row['active_videos'] ?? 0),
        'age18_videos' => (int)($row['age18_videos'] ?? 0),
        'hidden_videos' => (int)($row['hidden_videos'] ?? 0),
        'blocked_videos' => (int)($row['blocked_videos'] ?? 0),
        'restricted_videos' => (int)($row['restricted_videos'] ?? 0),
        'total_views' => (int)($row['total_views'] ?? 0),
        'total_users' => (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn(),
        'total_comments' => (int)$pdo->query('SELECT COUNT(*) FROM comments')->fetchColumn(),
    ];
}

function fetch_recent_comments(int $limit = 15): array
{
    $stmt = db()->prepare("
        SELECT c.id, c.video_id, c.user_id, c.body, c.created_at,
               u.display_name AS author_name, u.username AS author_username,
               u.role AS author_role, u.avatar_color AS author_color,
               v.title AS video_title
        FROM comments c
        JOIN users u ON u.id = c.user_id
        JOIN videos v ON v.id = c.video_id
        ORDER BY c.created_at DESC, c.id DESC
        LIMIT " . max(1, (int)$limit));
    $stmt->execute();
    return $stmt->fetchAll();
}

function fetch_comments(int $videoId): array
{
    $stmt = db()->prepare("
        SELECT c.id, c.video_id, c.user_id, c.body, c.created_at,
               u.username AS author_username,
               u.display_name AS author_name,
               u.role AS author_role,
               u.avatar_color AS author_color
        FROM comments c
        JOIN users u ON u.id = c.user_id
        WHERE c.video_id = :vid
        ORDER BY c.created_at DESC, c.id DESC
    ");
    $stmt->execute([':vid' => $videoId]);
    return $stmt->fetchAll();
}

function fetch_reaction_counts(int $videoId): array
{
    $stmt = db()->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN reaction = 1 THEN 1 ELSE 0 END), 0) AS likes,
            COALESCE(SUM(CASE WHEN reaction = -1 THEN 1 ELSE 0 END), 0) AS dislikes
        FROM video_reactions
        WHERE video_id = :vid
    ");
    $stmt->execute([':vid' => $videoId]);
    $row = $stmt->fetch() ?: ['likes' => 0, 'dislikes' => 0];
    return [
        'likes' => (int)$row['likes'],
        'dislikes' => (int)$row['dislikes'],
    ];
}

// +1 просмотр не чаще раза в 30 минут на пользователя (через сессию)
function increment_views(int $videoId): void
{
    if (!isset($_SESSION['viewed_videos']) || !is_array($_SESSION['viewed_videos'])) {
        $_SESSION['viewed_videos'] = [];
    }
    $now = time();
    $last = (int)($_SESSION['viewed_videos'][$videoId] ?? 0);
    if ($now - $last < 1800) {
        return;
    }
    $_SESSION['viewed_videos'][$videoId] = $now;
    $stmt = db()->prepare('UPDATE videos SET views = views + 1 WHERE id = :id');
    $stmt->execute([':id' => $videoId]);
}

// Удаление записи о ролике и загруженных файлов с диска
function delete_video(int $videoId): bool
{
    $stmt = db()->prepare('SELECT video_file, thumbnail_file FROM videos WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $videoId]);
    $video = $stmt->fetch();
    if (!$video) {
        return false;
    }

    $del = db()->prepare('DELETE FROM videos WHERE id = :id');
    $del->execute([':id' => $videoId]);

    if (!empty($video['video_file'])) {
        $vPath = UPLOADS_DIR . DIRECTORY_SEPARATOR . basename((string)$video['video_file']);
        if (is_file($vPath)) {
            @unlink($vPath);
        }
    }

    // Общие SVG-обложки демо-роликов не удаляем
    $thumbName = (string)($video['thumbnail_file'] ?? '');
    if ($thumbName !== '' && !str_starts_with($thumbName, 'film-') && !str_starts_with($thumbName, 'demo-')) {
        $tPath = THUMBS_DIR . DIRECTORY_SEPARATOR . basename($thumbName);
        if (is_file($tPath)) {
            @unlink($tPath);
        }
    }

    return true;
}

// Проверка и сохранение загруженного видеофайла
function save_uploaded_video(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => upload_error_message((int)($file['error'] ?? UPLOAD_ERR_NO_FILE), 'видео')];
    }

    $size = (int)($file['size'] ?? 0);
    if ($size <= 0) {
        return ['ok' => false, 'error' => 'Загруженный видеофайл пуст.'];
    }
    if ($size > MAX_VIDEO_SIZE) {
        return ['ok' => false, 'error' => 'Размер видео превышает лимит ' . format_filesize(MAX_VIDEO_SIZE) . '.'];
    }

    $origName = basename((string)($file['name'] ?? ''));
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_VIDEO_EXTS, true)) {
        return ['ok' => false, 'error' => 'Недопустимый формат видео. Разрешены: MP4, WebM, OGG.'];
    }

    $tmpName = (string)($file['tmp_name'] ?? '');
    if (!is_uploaded_file($tmpName)) {
        return ['ok' => false, 'error' => 'Некорректная загрузка видеофайла.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detectedMime = (string)$finfo->file($tmpName);
    if (!in_array($detectedMime, ALLOWED_VIDEO_MIMES, true)) {
        return ['ok' => false, 'error' => 'Файл не прошёл проверку MIME-типа (' . $detectedMime . ').'];
    }

    $mimeMap = [
        'mp4' => 'video/mp4',
        'webm' => 'video/webm',
        'ogg' => 'video/ogg',
    ];
    $safeName = 'vid_' . bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = UPLOADS_DIR . DIRECTORY_SEPARATOR . $safeName;
    if (!move_uploaded_file($tmpName, $dest)) {
        return ['ok' => false, 'error' => 'Не удалось сохранить видеофайл на сервере.'];
    }

    return [
        'ok' => true,
        'filename' => $safeName,
        'mime' => $mimeMap[$ext] ?? $detectedMime,
        'size' => $size,
    ];
}

// Проверка и сохранение необязательной обложки
function save_uploaded_thumb(array $file): array
{
    $err = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'filename' => null];
    }
    if ($err !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => upload_error_message($err, 'обложки')];
    }

    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > MAX_THUMB_SIZE) {
        return ['ok' => false, 'error' => 'Обложка должна быть не больше ' . format_filesize(MAX_THUMB_SIZE) . '.'];
    }

    $origName = basename((string)($file['name'] ?? ''));
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_THUMB_EXTS, true)) {
        return ['ok' => false, 'error' => 'Недопустимый формат обложки. Разрешены: JPG, PNG, WebP.'];
    }

    $tmpName = (string)($file['tmp_name'] ?? '');
    if (!is_uploaded_file($tmpName)) {
        return ['ok' => false, 'error' => 'Некорректная загрузка файла обложки.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detectedMime = (string)$finfo->file($tmpName);
    if (!in_array($detectedMime, ALLOWED_THUMB_MIMES, true)) {
        return ['ok' => false, 'error' => 'Обложка должна быть изображением JPG, PNG или WebP.'];
    }

    $imgInfo = @getimagesize($tmpName);
    if ($imgInfo === false) {
        return ['ok' => false, 'error' => 'Файл обложки повреждён или не является изображением.'];
    }

    $safeExt = $ext === 'jpeg' ? 'jpg' : $ext;
    $safeName = 'thumb_' . bin2hex(random_bytes(12)) . '.' . $safeExt;
    $dest = THUMBS_DIR . DIRECTORY_SEPARATOR . $safeName;
    if (!move_uploaded_file($tmpName, $dest)) {
        return ['ok' => false, 'error' => 'Не удалось сохранить файл обложки.'];
    }

    return ['ok' => true, 'filename' => $safeName];
}

function upload_error_message(int $code, string $label): string
{
    return match ($code) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Размер файла ' . $label . ' превышает допустимый лимит сервера.',
        UPLOAD_ERR_PARTIAL => 'Файл ' . $label . ' загружен лишь частично. Попробуйте снова.',
        UPLOAD_ERR_NO_FILE => 'Выберите файл ' . $label . ' для загрузки.',
        default => 'Ошибка при загрузке файла ' . $label . ' (код ' . $code . ').',
    };
}
