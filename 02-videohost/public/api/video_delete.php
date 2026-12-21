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
    json_response(['ok' => false, 'error' => 'Неверный CSRF-токен.'], 403);
}

$user = current_user();
if ($user === null) {
    json_response(['ok' => false, 'error' => 'Требуется авторизация.'], 401);
}

$videoId = (int)($data['video_id'] ?? 0);
if ($videoId <= 0) {
    json_response(['ok' => false, 'error' => 'Не указано видео.'], 400);
}

$video = fetch_video_by_id($videoId, $user);
if ($video === null) {
    json_response(['ok' => false, 'error' => 'Видео не найдено.'], 404);
}

if (!can_manage_video($video, $user)) {
    json_response(['ok' => false, 'error' => 'Недостаточно прав для удаления этого видео.'], 403);
}

delete_video($videoId);

json_response([
    'ok' => true,
    'video_id' => $videoId,
    'message' => 'Видеоролик успешно удалён.',
]);
