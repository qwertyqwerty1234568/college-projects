<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/auth.php';
require_once dirname(__DIR__, 2) . '/src/videos.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_response(['ok' => false, 'error' => 'Метод не поддерживается.'], 405);
}

$data = read_json_body();
if (!$data) {
    $data = $_POST;
}

if (!verify_csrf(request_csrf_token($data))) {
    json_response(['ok' => false, 'error' => 'Неверный CSRF-токен. Обновите страницу.'], 403);
}

$user = current_user();
if ($user === null) {
    json_response([
        'ok' => false,
        'login_required' => true,
        'error' => 'Войдите в аккаунт, чтобы оставлять комментарии.',
    ], 401);
}

$action = (string)($data['action'] ?? 'add');

if ($action === 'add') {
    $videoId = (int)($data['video_id'] ?? 0);
    $body = trim((string)($data['body'] ?? ''));

    if ($videoId <= 0) {
        json_response(['ok' => false, 'error' => 'Не указано видео.'], 400);
    }
    if (mb_strlen($body, 'UTF-8') < 2) {
        json_response(['ok' => false, 'error' => 'Комментарий слишком короткий (минимум 2 символа).'], 400);
    }
    if (mb_strlen($body, 'UTF-8') > 1500) {
        json_response(['ok' => false, 'error' => 'Комментарий не должен превышать 1500 символов.'], 400);
    }

    $video = fetch_video_by_id($videoId, $user);
    if ($video === null) {
        json_response(['ok' => false, 'error' => 'Видео не найдено.'], 404);
    }
    if (($video['status'] ?? '') === 'blocked' && !is_admin($user)) {
        json_response(['ok' => false, 'error' => 'Комментирование заблокированного видео недоступно.'], 403);
    }
    if (($video['status'] ?? '') === 'hidden' && !is_admin($user) && (int)$video['user_id'] !== (int)$user['id']) {
        json_response(['ok' => false, 'error' => 'Нет доступа к этому видео.'], 403);
    }

    $stmt = db()->prepare('INSERT INTO comments (video_id, user_id, body) VALUES (:vid, :uid, :body)');
    $stmt->execute([
        ':vid' => $videoId,
        ':uid' => (int)$user['id'],
        ':body' => $body,
    ]);
    $commentId = (int)db()->lastInsertId();

    $countStmt = db()->prepare('SELECT COUNT(*) FROM comments WHERE video_id = :vid');
    $countStmt->execute([':vid' => $videoId]);
    $total = (int)$countStmt->fetchColumn();

    json_response([
        'ok' => true,
        'action' => 'add',
        'count' => $total,
        'comment' => [
            'id' => $commentId,
            'video_id' => $videoId,
            'user_id' => (int)$user['id'],
            'author_name' => $user['display_name'],
            'author_username' => $user['username'],
            'author_role' => $user['role'],
            'author_color' => $user['avatar_color'],
            'initials' => user_initials($user['display_name']),
            'body' => $body,
            'time_ago' => 'только что',
            'can_delete' => true,
        ],
    ], 201);
}

if ($action === 'delete') {
    $commentId = (int)($data['comment_id'] ?? 0);
    if ($commentId <= 0) {
        json_response(['ok' => false, 'error' => 'Не указан комментарий.'], 400);
    }

    $stmt = db()->prepare('SELECT id, video_id, user_id FROM comments WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $commentId]);
    $comment = $stmt->fetch();
    if (!$comment) {
        json_response(['ok' => false, 'error' => 'Комментарий не найден.'], 404);
    }

    if (!is_admin($user) && (int)$comment['user_id'] !== (int)$user['id']) {
        json_response(['ok' => false, 'error' => 'Можно удалять только собственные комментарии.'], 403);
    }

    $del = db()->prepare('DELETE FROM comments WHERE id = :id');
    $del->execute([':id' => $commentId]);

    $countStmt = db()->prepare('SELECT COUNT(*) FROM comments WHERE video_id = :vid');
    $countStmt->execute([':vid' => (int)$comment['video_id']]);
    $total = (int)$countStmt->fetchColumn();

    json_response([
        'ok' => true,
        'action' => 'delete',
        'comment_id' => $commentId,
        'video_id' => (int)$comment['video_id'],
        'count' => $total,
    ]);
}

json_response(['ok' => false, 'error' => 'Неизвестное действие.'], 400);
