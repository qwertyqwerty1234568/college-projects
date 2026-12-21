<?php
declare(strict_types=1);

define('APP_NAME', 'ПЛЁНКА');
define('APP_TAGLINE', 'Архив независимого видео');
define('BASE_DIR', dirname(__DIR__));
define('PUBLIC_DIR', BASE_DIR . DIRECTORY_SEPARATOR . 'public');
define('STORAGE_DIR', BASE_DIR . DIRECTORY_SEPARATOR . 'storage');
define('UPLOADS_DIR', STORAGE_DIR . DIRECTORY_SEPARATOR . 'uploads');
define('THUMBS_DIR', STORAGE_DIR . DIRECTORY_SEPARATOR . 'thumbs');
define('DB_PATH', STORAGE_DIR . DIRECTORY_SEPARATOR . 'videohost.sqlite');

define('MAX_VIDEO_SIZE', 50 * 1024 * 1024); // 50 МБ
define('MAX_THUMB_SIZE', 5 * 1024 * 1024);  // 5 МБ

define('ALLOWED_VIDEO_EXTS', ['mp4', 'webm', 'ogg']);
define('ALLOWED_VIDEO_MIMES', [
    'video/mp4',
    'video/webm',
    'video/ogg',
    'application/ogg',
    'video/x-m4v',
]);

define('ALLOWED_THUMB_EXTS', ['jpg', 'jpeg', 'png', 'webp']);
define('ALLOWED_THUMB_MIMES', [
    'image/jpeg',
    'image/png',
    'image/webp',
]);

define('CATEGORIES', [
    'Документалистика' => 'Документалистика',
    'Кино' => 'Кино',
    'Музыка' => 'Музыка',
    'Фото и свет' => 'Фото и свет',
    'Путешествия' => 'Путешествия',
    'Архитектура' => 'Архитектура',
]);

define('RESTRICTION_STATUSES', [
    'active' => [
        'label' => 'Допущено',
        'short' => 'Допущено',
        'class' => 'stamp-active',
        'description' => 'Ролик открыт для всех зрителей и гостей архива без ограничений',
    ],
    'age_18' => [
        'label' => '18+ (возрастное)',
        'short' => '18+',
        'class' => 'stamp-age18',
        'description' => 'Перед показом выводится карточка подтверждения возраста 18+',
    ],
    'hidden' => [
        'label' => 'Скрыто',
        'short' => 'Скрыто',
        'class' => 'stamp-hidden',
        'description' => 'Убрано из общей ленты; доступно только автору и редактору',
    ],
    'blocked' => [
        'label' => 'Заблокировано',
        'short' => 'Заблокировано',
        'class' => 'stamp-blocked',
        'description' => 'Воспроизведение закрыто для зрителей на уровне сервера; редактор может снять блок',
    ],
]);

// Создаём папки хранения, если их ещё нет
foreach ([STORAGE_DIR, UPLOADS_DIR, THUMBS_DIR] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

// Настройка сессии
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('PLENKA_SID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
    ]);
    session_start();
}

// Экранирование вывода от XSS
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function format_frame_no(int $id): string
{
    return '№' . str_pad((string)$id, 2, '0', STR_PAD_LEFT);
}

// CSRF-токен сессии
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(?string $token): bool
{
    if (!is_string($token) || $token === '' || empty($_SESSION['csrf_token'])) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

// Читает CSRF-токен из POST, JSON-тела или заголовка X-CSRF-Token
function request_csrf_token(?array $jsonBody = null): ?string
{
    if (isset($_POST['csrf_token']) && is_string($_POST['csrf_token'])) {
        return $_POST['csrf_token'];
    }
    if (is_array($jsonBody) && isset($jsonBody['csrf_token']) && is_string($jsonBody['csrf_token'])) {
        return $jsonBody['csrf_token'];
    }
    $header = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    return is_string($header) && $header !== '' ? $header : null;
}

function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function flash_get(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

function json_response(array $payload, int $statusCode = 200): never
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function is_admin(?array $user): bool
{
    return $user !== null && ($user['role'] ?? '') === 'admin';
}

// Доступ к просмотру ролика в общей ленте
function can_view_in_feed(array $video, ?array $user): bool
{
    $status = $video['status'] ?? 'active';
    if ($status === 'active' || $status === 'age_18') {
        return true;
    }
    if (is_admin($user)) {
        return true;
    }
    if ($status === 'hidden' && $user !== null && (int)$video['user_id'] === (int)$user['id']) {
        return true;
    }
    return false;
}

// Доступ к потоковой отдаче видеофайла
function can_stream_video(array $video, ?array $user): bool
{
    $status = $video['status'] ?? 'active';
    if (is_admin($user)) {
        return true;
    }
    if ($status === 'blocked') {
        return false;
    }
    if ($status === 'hidden') {
        return $user !== null && (int)$video['user_id'] === (int)$user['id'];
    }
    return true;
}

// Право удалять и управлять роликом
function can_manage_video(array $video, ?array $user): bool
{
    if ($user === null) {
        return false;
    }
    if (is_admin($user)) {
        return true;
    }
    return (int)$video['user_id'] === (int)$user['id'];
}

function status_badge_meta(string $status): array
{
    return RESTRICTION_STATUSES[$status] ?? RESTRICTION_STATUSES['active'];
}

function format_views(int $views): string
{
    if ($views >= 1_000_000) {
        return number_format($views / 1_000_000, 1, ',', ' ') . ' млн просм.';
    }
    if ($views >= 10_000) {
        return number_format($views / 1_000, 0, ',', ' ') . ' тыс. просм.';
    }
    return number_format($views, 0, ',', ' ') . ' ' . ru_plural($views, 'просмотр', 'просмотра', 'просмотров');
}

// Склонение русских существительных по числу
function ru_plural(int $n, string $one, string $few, string $many): string
{
    $n = abs($n) % 100;
    $n1 = $n % 10;
    if ($n > 10 && $n < 20) {
        return $many;
    }
    if ($n1 > 1 && $n1 < 5) {
        return $few;
    }
    if ($n1 === 1) {
        return $one;
    }
    return $many;
}

function format_duration(int $seconds): string
{
    if ($seconds <= 0) {
        return '—';
    }
    $h = intdiv($seconds, 3600);
    $m = intdiv($seconds % 3600, 60);
    $s = $seconds % 60;
    if ($h > 0) {
        return sprintf('%d:%02d:%02d', $h, $m, $s);
    }
    return sprintf('%02d:%02d', $m, $s);
}

function format_filesize(int $bytes): string
{
    if ($bytes <= 0) {
        return 'Архив';
    }
    if ($bytes >= 1024 * 1024) {
        return number_format($bytes / (1024 * 1024), 1, ',', ' ') . ' МБ';
    }
    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 0, ',', ' ') . ' КБ';
    }
    return $bytes . ' Б';
}

function format_date_ru(string $datetime): string
{
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    $months = [
        1 => 'янв', 2 => 'фев', 3 => 'мар', 4 => 'апр',
        5 => 'мая', 6 => 'июн', 7 => 'июл', 8 => 'авг',
        9 => 'сен', 10 => 'окт', 11 => 'ноя', 12 => 'дек',
    ];
    $m = (int)date('n', $ts);
    return sprintf('%d %s %s', (int)date('j', $ts), $months[$m] ?? '', date('Y', $ts));
}

function time_ago_ru(string $datetime): string
{
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    $diff = time() - $ts;
    if ($diff < 60) {
        return 'только что';
    }
    if ($diff < 3600) {
        $m = intdiv($diff, 60);
        return $m . ' ' . ru_plural($m, 'минуту', 'минуты', 'минут') . ' назад';
    }
    if ($diff < 86400) {
        $h = intdiv($diff, 3600);
        return $h . ' ' . ru_plural($h, 'час', 'часа', 'часов') . ' назад';
    }
    if ($diff < 86400 * 30) {
        $d = intdiv($diff, 86400);
        return $d . ' ' . ru_plural($d, 'день', 'дня', 'дней') . ' назад';
    }
    return format_date_ru($datetime);
}

function user_initials(string $name): string
{
    $trimmed = trim($name);
    if ($trimmed === '') {
        return '?';
    }
    $parts = preg_split('/\s+/u', $trimmed) ?: [$trimmed];
    if (count($parts) >= 2) {
        return mb_strtoupper(mb_substr($parts[0], 0, 1, 'UTF-8') . mb_substr($parts[1], 0, 1, 'UTF-8'), 'UTF-8');
    }
    return mb_strtoupper(mb_substr($trimmed, 0, 2, 'UTF-8'), 'UTF-8');
}

function video_thumb_url(array $video): string
{
    $file = $video['thumbnail_file'] ?? '';
    if (!is_string($file) || $file === '') {
        return '';
    }
    return '/media.php?type=thumb&id=' . (int)$video['id'];
}

function video_stream_url(array $video): string
{
    return '/media.php?type=video&id=' . (int)$video['id'];
}

// Перфорация по краям SVG-обложки
function svg_sprockets(int $x, int $count = 9): string
{
    $out = '';
    for ($i = 0; $i < $count; $i++) {
        $y = 28 + $i * 76;
        $out .= sprintf(
            '<rect x="%d" y="%d" width="24" height="38" rx="4" fill="#F4F1EA" fill-opacity="0.92" stroke="#141414" stroke-opacity="0.18" stroke-width="1"/>' . "\n",
            $x,
            $y
        );
    }
    return $out;
}

// Генерация SVG-обложки для демо-роликов
function generate_film_poster_svg(array $meta): string
{
    $frame = htmlspecialchars($meta['frame'], ENT_QUOTES | ENT_XML1, 'UTF-8');
    $titleLine1 = htmlspecialchars($meta['line1'], ENT_QUOTES | ENT_XML1, 'UTF-8');
    $titleLine2 = htmlspecialchars($meta['line2'], ENT_QUOTES | ENT_XML1, 'UTF-8');
    $sub = htmlspecialchars($meta['sub'], ENT_QUOTES | ENT_XML1, 'UTF-8');
    $badge = htmlspecialchars($meta['badge'], ENT_QUOTES | ENT_XML1, 'UTF-8');
    $code = htmlspecialchars($meta['code'], ENT_QUOTES | ENT_XML1, 'UTF-8');
    $bg = $meta['bg'];
    $ink = $meta['ink'];
    $accent = $meta['accent'];
    $stampBg = $meta['stamp_bg'];
    $stampInk = $meta['stamp_ink'];
    $artwork = $meta['artwork'];
    $leftSprockets = svg_sprockets(18, 9);
    $rightSprockets = svg_sprockets(1238, 9);

    return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1280 720" width="1280" height="720">
  <rect width="1280" height="720" fill="{$bg}"/>
  <rect x="0" y="0" width="60" height="720" fill="#141414"/>
  <rect x="1220" y="0" width="60" height="720" fill="#141414"/>
  {$leftSprockets}
  {$rightSprockets}
  <rect x="82" y="26" width="1116" height="668" fill="none" stroke="{$ink}" stroke-opacity="0.24" stroke-width="2"/>
  <line x1="82" y1="108" x2="1198" y2="108" stroke="{$ink}" stroke-opacity="0.2" stroke-width="2"/>
  <line x1="82" y1="538" x2="1198" y2="538" stroke="{$ink}" stroke-opacity="0.2" stroke-width="2"/>

  <g>
    {$artwork}
  </g>

  <rect x="108" y="48" width="196" height="40" rx="3" fill="{$stampBg}"/>
  <text x="206" y="74" font-family="IBM Plex Mono,Consolas,monospace" font-size="18" font-weight="700" fill="{$stampInk}" text-anchor="middle" letter-spacing="1.6">{$badge}</text>
  <text x="330" y="75" font-family="IBM Plex Mono,Consolas,monospace" font-size="19" font-weight="600" fill="{$ink}" fill-opacity="0.72" letter-spacing="1">{$code}</text>
  <text x="1168" y="77" font-family="IBM Plex Mono,Consolas,monospace" font-size="28" font-weight="700" fill="{$accent}" text-anchor="end">{$frame}</text>

  <rect x="83" y="539" width="1114" height="154" fill="{$bg}" fill-opacity="0.94"/>
  <text x="112" y="600" font-family="Unbounded,IBM Plex Sans,Segoe UI,sans-serif" font-size="40" font-weight="800" fill="{$ink}" letter-spacing="-0.6">{$titleLine1}</text>
  <text x="112" y="646" font-family="Unbounded,IBM Plex Sans,Segoe UI,sans-serif" font-size="34" font-weight="700" fill="{$accent}" letter-spacing="-0.4">{$titleLine2}</text>
  <text x="1168" y="668" font-family="IBM Plex Mono,Consolas,monospace" font-size="18" font-weight="500" fill="{$ink}" fill-opacity="0.68" text-anchor="end">{$sub}</text>
  <g transform="translate(1148,142)" stroke="{$ink}" stroke-opacity="0.35" stroke-width="2" fill="none">
    <circle r="16"/>
    <line x1="-24" y1="0" x2="24" y2="0"/>
    <line x1="0" y1="-24" x2="0" y2="24"/>
  </g>
</svg>
SVG;
}
