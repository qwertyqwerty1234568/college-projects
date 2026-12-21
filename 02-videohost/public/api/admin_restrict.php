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
if (!is_admin($user)) {
    json_response(['ok' => false, 'error' => 'Недостаточно прав. Требуется роль администратора.'], 403);
}

$videoId = (int)($data['video_id'] ?? 0);
$status = (string)($data['status'] ?? '');
$reason = trim((string)($data['reason'] ?? ''));

if ($videoId <= 0 || !isset(RESTRICTION_STATUSES[$status])) {
    json_response(['ok' => false, 'error' => 'Некорректное видео или статус ограничения.'], 400);
}
if (mb_strlen($reason, 'UTF-8') > 500) {
    json_response(['ok' => false, 'error' => 'Причина ограничения не должна превышать 500 символов.'], 400);
}

$check = db()->prepare('SELECT id FROM videos WHERE id = :id LIMIT 1');
$check->execute([':id' => $videoId]);
if (!$check->fetch()) {
    json_response(['ok' => false, 'error' => 'Видео не найдено.'], 404);
}

if ($status === 'active') {
    $stmt = db()->prepare("
        UPDATE videos
        SET status = 'active',
            restriction_reason = '',
            restricted_by = NULL,
            restricted_at = NULL,
            updated_at = datetime('now', 'localtime')
        WHERE id = :id
    ");
    $stmt->execute([':id' => $videoId]);
    $restrictedAt = null;
    $restrictedByName = null;
    $reason = '';
} else {
    $restrictedAt = date('Y-m-d H:i:s');
    $restrictedByName = $user['display_name'];
    $stmt = db()->prepare("
        UPDATE videos
        SET status = :status,
            restriction_reason = :reason,
            restricted_by = :by,
            restricted_at = :at,
            updated_at = datetime('now', 'localtime')
        WHERE id = :id
    ");
    $stmt->execute([
        ':status' => $status,
        ':reason' => $reason,
        ':by' => (int)$user['id'],
        ':at' => $restrictedAt,
        ':id' => $videoId,
    ]);
}

$badge = status_badge_meta($status);
$stats = fetch_admin_stats();

json_response([
    'ok' => true,
    'video_id' => $videoId,
    'status' => $status,
    'status_label' => $badge['label'],
    'status_short' => $badge['short'],
    'status_class' => $badge['class'],
    'reason' => $reason,
    'restricted_by' => $restrictedByName,
    'restricted_at' => $restrictedAt ? format_date_ru($restrictedAt) : null,
    'stats' => $stats,
]);
