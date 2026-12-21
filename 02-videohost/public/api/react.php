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
        'error' => 'Войдите в аккаунт, чтобы ставить лайки и дизлайки.',
    ], 401);
}

$videoId = (int)($data['video_id'] ?? 0);
$reaction = (int)($data['reaction'] ?? 0);
if ($videoId <= 0 || !in_array($reaction, [1, -1], true)) {
    json_response(['ok' => false, 'error' => 'Некорректные параметры реакции.'], 400);
}

$video = fetch_video_by_id($videoId, $user);
if ($video === null) {
    json_response(['ok' => false, 'error' => 'Видео не найдено.'], 404);
}
if (!can_view_in_feed($video, $user) && !is_admin($user) && ($video['status'] ?? '') !== 'blocked') {
    json_response(['ok' => false, 'error' => 'Нет доступа к этому видео.'], 403);
}
if (($video['status'] ?? '') === 'blocked' && !is_admin($user)) {
    json_response(['ok' => false, 'error' => 'Нельзя оценивать заблокированное видео.'], 403);
}

$pdo = db();
$stmt = $pdo->prepare('SELECT reaction FROM video_reactions WHERE video_id = :v AND user_id = :u LIMIT 1');
$stmt->execute([':v' => $videoId, ':u' => (int)$user['id']]);
$current = $stmt->fetchColumn();

$newReaction = 0;
if ($current === false) {
    $ins = $pdo->prepare('INSERT INTO video_reactions (video_id, user_id, reaction) VALUES (:v, :u, :r)');
    $ins->execute([':v' => $videoId, ':u' => (int)$user['id'], ':r' => $reaction]);
    $newReaction = $reaction;
} elseif ((int)$current === $reaction) {
    // Повторное нажатие снимает оценку
    $del = $pdo->prepare('DELETE FROM video_reactions WHERE video_id = :v AND user_id = :u');
    $del->execute([':v' => $videoId, ':u' => (int)$user['id']]);
    $newReaction = 0;
} else {
    // Смена лайка на дизлайк или наоборот
    $upd = $pdo->prepare('UPDATE video_reactions SET reaction = :r WHERE video_id = :v AND user_id = :u');
    $upd->execute([':r' => $reaction, ':v' => $videoId, ':u' => (int)$user['id']]);
    $newReaction = $reaction;
}

$counts = fetch_reaction_counts($videoId);

json_response([
    'ok' => true,
    'video_id' => $videoId,
    'user_reaction' => $newReaction,
    'likes' => $counts['likes'],
    'dislikes' => $counts['dislikes'],
]);
