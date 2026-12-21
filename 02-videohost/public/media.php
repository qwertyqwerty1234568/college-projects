<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/auth.php';
require_once dirname(__DIR__) . '/src/videos.php';

$type = (string)($_GET['type'] ?? 'video');
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0 || !in_array($type, ['video', 'thumb'], true)) {
    http_response_code(400);
    exit('Некорректный запрос медиафайла.');
}

$user = current_user();
$video = fetch_video_by_id($id, $user);
if ($video === null) {
    http_response_code(404);
    exit('Видео не найдено.');
}

// Проверка прав доступа к видео
if ($type === 'video') {
    if (!can_stream_video($video, $user)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Доступ к воспроизведению ограничен администратором.');
    }
    $rawFile = (string)($video['video_file'] ?? '');
    if ($rawFile === '') {
        http_response_code(404);
        exit('Демо-запись не содержит загруженного видеофайла.');
    }
    $baseDir = realpath(UPLOADS_DIR);
    $safeName = basename($rawFile);
    $fullPath = $baseDir !== false ? realpath($baseDir . DIRECTORY_SEPARATOR . $safeName) : false;
    if ($fullPath === false || $baseDir === false || !str_starts_with($fullPath, $baseDir) || !is_file($fullPath)) {
        http_response_code(404);
        exit('Видеофайл не найден на сервере.');
    }

    $mime = (string)($video['video_mime'] ?: 'video/mp4');
    stream_file_with_ranges($fullPath, $mime);
    exit;
}

// Выдача обложки
$status = (string)($video['status'] ?? 'active');
if ($status === 'hidden' && !is_admin($user) && ($user === null || (int)$video['user_id'] !== (int)$user['id'])) {
    http_response_code(403);
    exit('Обложка скрытого видео недоступна.');
}

$rawThumb = (string)($video['thumbnail_file'] ?? '');
if ($rawThumb === '') {
    http_response_code(404);
    exit('Обложка не найдена.');
}

$baseDir = realpath(THUMBS_DIR);
$safeName = basename($rawThumb);
$fullPath = $baseDir !== false ? realpath($baseDir . DIRECTORY_SEPARATOR . $safeName) : false;
if ($fullPath === false || $baseDir === false || !str_starts_with($fullPath, $baseDir) || !is_file($fullPath)) {
    http_response_code(404);
    exit('Файл обложки отсутствует.');
}

$ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
$mime = match ($ext) {
    'svg' => 'image/svg+xml',
    'png' => 'image/png',
    'webp' => 'image/webp',
    'jpg', 'jpeg' => 'image/jpeg',
    default => 'application/octet-stream',
};

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($fullPath));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=3600');
readfile($fullPath);
exit;

// Потоковая отдача файла с поддержкой HTTP 206 Range для перемотки
function stream_file_with_ranges(string $path, string $mime): void
{
    $size = filesize($path);
    if ($size === false) {
        http_response_code(500);
        exit('Не удалось определить размер файла.');
    }

    $start = 0;
    $end = $size - 1;

    header('Content-Type: ' . $mime);
    header('Accept-Ranges: bytes');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=1800');

    if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/i', $_SERVER['HTTP_RANGE'], $matches)) {
        $rangeStart = $matches[1] === '' ? null : (int)$matches[1];
        $rangeEnd = $matches[2] === '' ? null : (int)$matches[2];

        if ($rangeStart === null && $rangeEnd !== null) {
            // Последние N байт
            $start = max(0, $size - $rangeEnd);
            $end = $size - 1;
        } else {
            $start = $rangeStart ?? 0;
            $end = $rangeEnd !== null ? min($rangeEnd, $size - 1) : $size - 1;
        }

        if ($start > $end || $start >= $size) {
            http_response_code(416);
            header("Content-Range: bytes */{$size}");
            exit;
        }

        http_response_code(206);
        header("Content-Range: bytes {$start}-{$end}/{$size}");
    } else {
        http_response_code(200);
    }

    $length = $end - $start + 1;
    header('Content-Length: ' . $length);

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'HEAD') {
        return;
    }

    $fp = fopen($path, 'rb');
    if ($fp === false) {
        http_response_code(500);
        exit;
    }
    if ($start > 0) {
        fseek($fp, $start);
    }

    $remaining = $length;
    $chunkSize = 64 * 1024;
    while ($remaining > 0 && !feof($fp) && connection_status() === CONNECTION_NORMAL) {
        $read = min($chunkSize, $remaining);
        $buffer = fread($fp, $read);
        if ($buffer === false || $buffer === '') {
            break;
        }
        echo $buffer;
        flush();
        $remaining -= strlen($buffer);
    }
    fclose($fp);
}
