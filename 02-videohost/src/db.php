<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

// Подключение к SQLite, автосоздание таблиц и демо-данных
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $isNewDb = !file_exists(DB_PATH);
    $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON;');
    $pdo->exec('PRAGMA journal_mode = WAL;');

    init_schema($pdo);
    if ($isNewDb || (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
        seed_demo_data($pdo);
    }
    ensure_demo_thumbs();

    return $pdo;
}

function init_schema(PDO $pdo): void
{
    $pdo->exec(<<<SQL
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE COLLATE NOCASE,
    display_name TEXT NOT NULL,
    email TEXT NOT NULL UNIQUE COLLATE NOCASE,
    password_hash TEXT NOT NULL,
    role TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('user', 'admin')),
    avatar_color TEXT NOT NULL DEFAULT '#D95D24',
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime'))
);

CREATE TABLE IF NOT EXISTS videos (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    title TEXT NOT NULL,
    description TEXT NOT NULL DEFAULT '',
    category TEXT NOT NULL DEFAULT 'Документалистика',
    video_file TEXT DEFAULT NULL,
    video_mime TEXT DEFAULT NULL,
    file_size INTEGER NOT NULL DEFAULT 0,
    thumbnail_file TEXT DEFAULT NULL,
    duration_sec INTEGER NOT NULL DEFAULT 0,
    views INTEGER NOT NULL DEFAULT 0,
    status TEXT NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'age_18', 'hidden', 'blocked')),
    restriction_reason TEXT NOT NULL DEFAULT '',
    restricted_by INTEGER DEFAULT NULL,
    restricted_at TEXT DEFAULT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    updated_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (restricted_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS video_reactions (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    video_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    reaction INTEGER NOT NULL CHECK (reaction IN (1, -1)),
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    UNIQUE (video_id, user_id),
    FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS comments (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    video_id INTEGER NOT NULL,
    user_id INTEGER NOT NULL,
    body TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT (datetime('now', 'localtime')),
    FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_videos_status ON videos(status);
CREATE INDEX IF NOT EXISTS idx_videos_category ON videos(category);
CREATE INDEX IF NOT EXISTS idx_videos_user_id ON videos(user_id);
CREATE INDEX IF NOT EXISTS idx_comments_video_id ON comments(video_id);
CREATE INDEX IF NOT EXISTS idx_reactions_video_id ON video_reactions(video_id);
SQL);
}

// Создаёт SVG-обложки для демо-роликов, если файлов ещё нет на диске
function ensure_demo_thumbs(): void
{
    $posters = [
        'film-baikal.svg' => [
            'frame' => '№01',
            'badge' => 'ПУТЕШЕСТВИЯ',
            'code' => '35MM · KODAK 200',
            'line1' => 'Байкал в феврале:',
            'line2' => 'прозрачный лёд и ветер',
            'sub' => 'ОЛЬГА САВЧЕНКО · 08:42',
            'bg' => '#EDE7DA',
            'ink' => '#141414',
            'accent' => '#1F6E5C',
            'stamp_bg' => '#1F6E5C',
            'stamp_ink' => '#FFFFFF',
            'artwork' => '
              <rect x="82" y="108" width="1116" height="430" fill="#D5E3DF"/>
              <circle cx="940" cy="240" r="106" fill="#D95D24"/>
              <polygon points="82,420 340,260 580,380 860,210 1198,350 1198,538 82,538" fill="#1F6E5C"/>
              <polygon points="82,470 300,340 520,445 780,315 1040,440 1198,390 1198,538 82,538" fill="#141414" fill-opacity="0.88"/>
              <line x1="210" y1="538" x2="355" y2="390" stroke="#F4F1EA" stroke-opacity="0.6" stroke-width="3"/>
              <line x1="355" y1="390" x2="465" y2="490" stroke="#F4F1EA" stroke-opacity="0.45" stroke-width="2"/>
              <line x1="640" y1="538" x2="770" y2="365" stroke="#F4F1EA" stroke-opacity="0.55" stroke-width="3"/>
              <line x1="770" y1="365" x2="980" y2="495" stroke="#F4F1EA" stroke-opacity="0.35" stroke-width="2"/>
              <line x1="90" y1="185" x2="540" y2="185" stroke="#141414" stroke-opacity="0.18" stroke-width="2" stroke-dasharray="10 8"/>
              <text x="116" y="170" font-family="IBM Plex Mono,Consolas,monospace" font-size="16" fill="#141414" fill-opacity="0.65">53°12′N 107°20′E · −24°C</text>
            ',
        ],
        'film-35mm.svg' => [
            'frame' => '№02',
            'badge' => 'ФОТО И СВЕТ',
            'code' => 'C-41 · 135 FILM',
            'line1' => 'Съёмка на 35 мм:',
            'line2' => 'проявка дома за вечер',
            'sub' => 'ДЕНИС ЛЕБЕДЕВ · 11:18',
            'bg' => '#F4F1EA',
            'ink' => '#141414',
            'accent' => '#D95D24',
            'stamp_bg' => '#D95D24',
            'stamp_ink' => '#FFFFFF',
            'artwork' => '
              <rect x="82" y="108" width="1116" height="430" fill="#1A1917"/>
              <rect x="150" y="190" width="210" height="260" rx="6" fill="#D95D24"/>
              <rect x="140" y="176" width="230" height="22" rx="3" fill="#F4F1EA"/>
              <rect x="140" y="446" width="230" height="22" rx="3" fill="#F4F1EA"/>
              <rect x="180" y="248" width="150" height="120" fill="#141414"/>
              <text x="255" y="302" font-family="Unbounded,sans-serif" font-size="38" font-weight="800" fill="#F4F1EA" text-anchor="middle">400</text>
              <text x="255" y="340" font-family="IBM Plex Mono,monospace" font-size="16" fill="#D95D24" text-anchor="middle">ISO · 36 EXP</text>
              <rect x="360" y="232" width="838" height="176" fill="#2A2723"/>
              <rect x="392" y="264" width="160" height="112" fill="#E8DCC8" fill-opacity="0.16" stroke="#D95D24" stroke-width="2"/>
              <rect x="576" y="264" width="160" height="112" fill="#D95D24" fill-opacity="0.28" stroke="#F4F1EA" stroke-width="2"/>
              <rect x="760" y="264" width="160" height="112" fill="#1F6E5C" fill-opacity="0.4" stroke="#F4F1EA" stroke-width="2"/>
              <rect x="944" y="264" width="160" height="112" fill="#F4F1EA" fill-opacity="0.14" stroke="#D95D24" stroke-width="2"/>
              <circle cx="656" cy="320" r="34" fill="#F4F1EA"/>
              <circle cx="840" cy="320" r="24" fill="none" stroke="#F4F1EA" stroke-width="4"/>
              <line x1="360" y1="248" x2="1198" y2="248" stroke="#F4F1EA" stroke-opacity="0.55" stroke-width="10" stroke-dasharray="14 14"/>
              <line x1="360" y1="392" x2="1198" y2="392" stroke="#F4F1EA" stroke-opacity="0.55" stroke-width="10" stroke-dasharray="14 14"/>
            ',
        ],
        'film-jazz.svg' => [
            'frame' => '№03',
            'badge' => 'МУЗЫКА',
            'code' => 'MONO · TAPE 1/4"',
            'line1' => 'Уличный джаз у',
            'line2' => 'канала Грибоедова',
            'sub' => 'ОЛЬГА САВЧЕНКО · 05:54',
            'bg' => '#EFE9DC',
            'ink' => '#141414',
            'accent' => '#B84817',
            'stamp_bg' => '#141414',
            'stamp_ink' => '#F4F1EA',
            'artwork' => '
              <rect x="82" y="108" width="1116" height="430" fill="#E39D46"/>
              <circle cx="380" cy="323" r="175" fill="#141414"/>
              <circle cx="380" cy="323" r="136" fill="none" stroke="#F4F1EA" stroke-opacity="0.18" stroke-width="2"/>
              <circle cx="380" cy="323" r="102" fill="none" stroke="#F4F1EA" stroke-opacity="0.22" stroke-width="2"/>
              <circle cx="380" cy="323" r="64" fill="#D95D24"/>
              <circle cx="380" cy="323" r="14" fill="#EFE9DC"/>
              <rect x="650" y="210" width="28" height="225" fill="#141414"/>
              <rect x="702" y="160" width="28" height="275" fill="#1F6E5C"/>
              <rect x="754" y="240" width="28" height="195" fill="#141414"/>
              <rect x="806" y="185" width="28" height="250" fill="#F4F1EA"/>
              <rect x="858" y="140" width="28" height="295" fill="#D95D24"/>
              <rect x="910" y="220" width="28" height="215" fill="#141414"/>
              <rect x="962" y="265" width="28" height="170" fill="#1F6E5C"/>
              <rect x="1014" y="195" width="28" height="240" fill="#141414"/>
              <rect x="1066" y="280" width="28" height="155" fill="#F4F1EA"/>
              <line x1="620" y1="435" x2="1140" y2="435" stroke="#141414" stroke-width="5"/>
            ',
        ],
        'film-lasttrip.svg' => [
            'frame' => '№04',
            'badge' => '18+ КИНО',
            'code' => 'ТИЗЕР · 2.39:1',
            'line1' => 'Короткометражка',
            'line2' => '«Последний рейс»',
            'sub' => 'ДЕНИС ЛЕБЕДЕВ · 02:17',
            'bg' => '#EDE6DA',
            'ink' => '#141414',
            'accent' => '#B4690E',
            'stamp_bg' => '#B4690E',
            'stamp_ink' => '#FFFFFF',
            'artwork' => '
              <rect x="82" y="108" width="1116" height="430" fill="#211D18"/>
              <polygon points="430,360 1198,130 1198,350" fill="#E6A94D" fill-opacity="0.22"/>
              <polygon points="430,395 1198,295 1198,538" fill="#D95D24" fill-opacity="0.25"/>
              <polygon points="82,538 560,295 720,295 1198,538" fill="#141414"/>
              <line x1="640" y1="300" x2="640" y2="538" stroke="#E6A94D" stroke-width="6" stroke-dasharray="22 18"/>
              <circle cx="240" cy="318" r="88" fill="#B4690E" stroke="#F4F1EA" stroke-width="5"/>
              <text x="240" y="340" font-family="Unbounded,sans-serif" font-size="60" font-weight="800" fill="#FFFFFF" text-anchor="middle">18+</text>
              <line x1="112" y1="458" x2="460" y2="458" stroke="#F4F1EA" stroke-opacity="0.4" stroke-width="2"/>
              <text x="112" y="492" font-family="IBM Plex Mono,monospace" font-size="18" fill="#E6A94D">ВНИМАНИЕ: ВСПЫШКИ СВЕТА</text>
            ',
        ],
        'film-mic.svg' => [
            'frame' => '№05',
            'badge' => 'СКРЫТО · ЧЕРНОВИК',
            'code' => 'DOC · WAV TEST',
            'line1' => 'Тест микрофона:',
            'line2' => 'черновая запись в подвале',
            'sub' => 'ОЛЬГА САВЧЕНКО · 14:05',
            'bg' => '#EFECE4',
            'ink' => '#141414',
            'accent' => '#4E4B44',
            'stamp_bg' => '#4E4B44',
            'stamp_ink' => '#FFFFFF',
            'artwork' => '
              <rect x="82" y="108" width="1116" height="430" fill="#DFDBD0"/>
              <g stroke="#141414" stroke-opacity="0.09" stroke-width="1">
                <line x1="82" y1="194" x2="1198" y2="194"/>
                <line x1="82" y1="280" x2="1198" y2="280"/>
                <line x1="82" y1="366" x2="1198" y2="366"/>
                <line x1="82" y1="452" x2="1198" y2="452"/>
                <line x1="305" y1="108" x2="305" y2="538"/>
                <line x1="528" y1="108" x2="528" y2="538"/>
                <line x1="751" y1="108" x2="751" y2="538"/>
                <line x1="974" y1="108" x2="974" y2="538"/>
              </g>
              <polyline points="110,324 165,324 190,260 218,392 250,235 282,415 320,300 355,345 390,210 422,442 460,280 495,358 532,324 585,324 615,248 648,402 688,180 720,468 756,272 795,380 830,308 870,336 912,265 948,382 990,324 1060,324 1095,295 1130,350 1168,324" fill="none" stroke="#1F6E5C" stroke-width="7" stroke-linejoin="round"/>
              <rect x="440" y="136" width="400" height="44" fill="#141414"/>
              <text x="640" y="165" font-family="IBM Plex Mono,monospace" font-size="18" fill="#F4F1EA" text-anchor="middle" letter-spacing="2">ТОЛЬКО АВТОР И АДМИН</text>
            ',
        ],
        'film-bridge.svg' => [
            'frame' => '№06',
            'badge' => 'ЗАБЛОКИРОВАНО',
            'code' => 'АРХИВ · МОДЕРАЦИЯ',
            'line1' => 'Экстремальный спуск',
            'line2' => 'по закрытому мосту',
            'sub' => 'ДЕНИС ЛЕБЕДЕВ · 06:48',
            'bg' => '#F0E6E4',
            'ink' => '#141414',
            'accent' => '#A82924',
            'stamp_bg' => '#A82924',
            'stamp_ink' => '#FFFFFF',
            'artwork' => '
              <rect x="82" y="108" width="1116" height="430" fill="#291A19"/>
              <g stroke="#F4F1EA" stroke-opacity="0.24" stroke-width="10" fill="none">
                <line x1="82" y1="538" x2="620" y2="108"/>
                <line x1="300" y1="538" x2="840" y2="108"/>
                <line x1="560" y1="538" x2="1100" y2="108"/>
                <line x1="820" y1="538" x2="1198" y2="236"/>
                <line x1="82" y1="360" x2="1198" y2="360"/>
                <line x1="82" y1="210" x2="1198" y2="210"/>
              </g>
              <g transform="rotate(-7 640 320)">
                <rect x="120" y="268" width="1040" height="106" fill="#A82924" stroke="#F4F1EA" stroke-width="4"/>
                <text x="640" y="336" font-family="Unbounded,sans-serif" font-size="42" font-weight="800" fill="#FFFFFF" text-anchor="middle" letter-spacing="3">ДОСТУП ОГРАНИЧЕН</text>
              </g>
            ',
        ],
    ];

    foreach ($posters as $filename => $meta) {
        $path = THUMBS_DIR . DIRECTORY_SEPARATOR . $filename;
        if (!file_exists($path)) {
            @file_put_contents($path, generate_film_poster_svg($meta));
        }
    }
}

// Заполнение базы начальными пользователями и роликами
function seed_demo_data(PDO $pdo): void
{
    $pdo->beginTransaction();
    try {
        $insertUser = $pdo->prepare(
            'INSERT INTO users (username, display_name, email, password_hash, role, avatar_color, created_at)
             VALUES (:username, :display_name, :email, :password_hash, :role, :avatar_color, :created_at)'
        );

        $users = [
            [
                'username' => 'admin',
                'display_name' => 'Кирилл Громов',
                'email' => 'admin@plenka.local',
                'password' => 'admin123',
                'role' => 'admin',
                'color' => '#141414',
                'created_at' => date('Y-m-d H:i:s', strtotime('-45 days')),
            ],
            [
                'username' => 'olga',
                'display_name' => 'Ольга Савченко',
                'email' => 'olga@plenka.local',
                'password' => 'user123',
                'role' => 'user',
                'color' => '#D95D24',
                'created_at' => date('Y-m-d H:i:s', strtotime('-30 days')),
            ],
            [
                'username' => 'denis',
                'display_name' => 'Денис Лебедев',
                'email' => 'denis@plenka.local',
                'password' => 'user123',
                'role' => 'user',
                'color' => '#1F6E5C',
                'created_at' => date('Y-m-d H:i:s', strtotime('-24 days')),
            ],
        ];

        $userIds = [];
        foreach ($users as $u) {
            $insertUser->execute([
                ':username' => $u['username'],
                ':display_name' => $u['display_name'],
                ':email' => $u['email'],
                ':password_hash' => password_hash($u['password'], PASSWORD_DEFAULT),
                ':role' => $u['role'],
                ':avatar_color' => $u['color'],
                ':created_at' => $u['created_at'],
            ]);
            $userIds[$u['username']] = (int)$pdo->lastInsertId();
        }

        $insertVideo = $pdo->prepare(
            'INSERT INTO videos (
                user_id, title, description, category, video_file, video_mime, file_size,
                thumbnail_file, duration_sec, views, status, restriction_reason, restricted_by, restricted_at, created_at, updated_at
            ) VALUES (
                :user_id, :title, :description, :category, NULL, NULL, 0,
                :thumbnail_file, :duration_sec, :views, :status, :restriction_reason, :restricted_by, :restricted_at, :created_at, :updated_at
            )'
        );

        $videos = [
            [
                'user' => 'olga',
                'title' => 'Байкал в феврале: прозрачный лёд и ветер',
                'description' => "Экспедиционный очерк с острова Ольхон, снятый за три морозных дня.\nХруст станового льда, низкое зимнее солнце и тишина открытых ледяных полей. Использована цветная плёнка Kodak Gold 200 и полевой рекордер.",
                'category' => 'Путешествия',
                'thumb' => 'film-baikal.svg',
                'duration' => 522,
                'views' => 1420,
                'status' => 'active',
                'reason' => '',
                'restricted_by' => null,
                'restricted_at' => null,
                'created' => '-11 days',
            ],
            [
                'user' => 'denis',
                'title' => 'Съёмка на 35 мм: проявка дома за вечер',
                'description' => "Подробная инструкция по ручной проявке цветного негатива по процессу C-41 на обычной кухне.\nТемпературный контроль водяной бани, заправка плёнки в бачок в темноте и базовое сканирование кадров.",
                'category' => 'Фото и свет',
                'thumb' => 'film-35mm.svg',
                'duration' => 678,
                'views' => 984,
                'status' => 'active',
                'reason' => '',
                'restricted_by' => null,
                'restricted_at' => null,
                'created' => '-8 days',
            ],
            [
                'user' => 'olga',
                'title' => 'Уличный джаз у канала Грибоедова',
                'description' => "Случайная вечерняя запись квартета на набережной Санкт-Петербурга.\nСаксофон, контрабас и звук воды под гранитными мостами — снято одним планом без штатива.",
                'category' => 'Музыка',
                'thumb' => 'film-jazz.svg',
                'duration' => 354,
                'views' => 763,
                'status' => 'active',
                'reason' => '',
                'restricted_by' => null,
                'restricted_at' => null,
                'created' => '-6 days',
            ],
            [
                'user' => 'denis',
                'title' => 'Короткометражка «Последний рейс» — тизер',
                'description' => "Официальный тизер ночной камерной драмы о диспетчере дальнего маршрута.\nВнимание: ролик имеет возрастную маркировку 18+ из-за тревожной атмосферы и резкого света.",
                'category' => 'Кино',
                'thumb' => 'film-lasttrip.svg',
                'duration' => 137,
                'views' => 512,
                'status' => 'age_18',
                'reason' => 'Напряжённые сцены, резкие вспышки стробоскопа и тревожное звуковое оформление.',
                'restricted_by' => $userIds['admin'],
                'restricted_at' => date('Y-m-d H:i:s', strtotime('-4 days')),
                'created' => '-5 days',
            ],
            [
                'user' => 'olga',
                'title' => 'Тест микрофона: черновая запись в подвале',
                'description' => "Рабочая проба петличного микрофона и направленной пушки в бетонном помещении.\nМатериал временно скрыт из каталога до чистки фонового гула и сведения дорожек.",
                'category' => 'Документалистика',
                'thumb' => 'film-mic.svg',
                'duration' => 845,
                'views' => 29,
                'status' => 'hidden',
                'reason' => 'Черновая аудиозапись, скрыта из общей ленты до очистки шумов и финального монтажа.',
                'restricted_by' => $userIds['admin'],
                'restricted_at' => date('Y-m-d H:i:s', strtotime('-2 days')),
                'created' => '-3 days',
            ],
            [
                'user' => 'denis',
                'title' => 'Экстремальный спуск по закрытому мосту',
                'description' => "Ночная съёмка конструкций старого инженерного моста и спуск с верхнего яруса без разрешения администрации объекта.",
                'category' => 'Архитектура',
                'thumb' => 'film-bridge.svg',
                'duration' => 408,
                'views' => 214,
                'status' => 'blocked',
                'reason' => 'Нарушение правил безопасности площадки: проникновение и съёмка на закрытом инженерном объекте без страховки.',
                'restricted_by' => $userIds['admin'],
                'restricted_at' => date('Y-m-d H:i:s', strtotime('-1 days')),
                'created' => '-2 days',
            ],
        ];

        $videoIds = [];
        foreach ($videos as $idx => $v) {
            $ts = date('Y-m-d H:i:s', strtotime($v['created']));
            $insertVideo->execute([
                ':user_id' => $userIds[$v['user']],
                ':title' => $v['title'],
                ':description' => $v['description'],
                ':category' => $v['category'],
                ':thumbnail_file' => $v['thumb'],
                ':duration_sec' => $v['duration'],
                ':views' => $v['views'],
                ':status' => $v['status'],
                ':restriction_reason' => $v['reason'],
                ':restricted_by' => $v['restricted_by'],
                ':restricted_at' => $v['restricted_at'],
                ':created_at' => $ts,
                ':updated_at' => $ts,
            ]);
            $videoIds[$idx] = (int)$pdo->lastInsertId();
        }

        // Тестовые реакции
        $insertReaction = $pdo->prepare(
            'INSERT INTO video_reactions (video_id, user_id, reaction) VALUES (:video_id, :user_id, :reaction)'
        );
        $reactions = [
            [$videoIds[0], $userIds['admin'], 1],
            [$videoIds[0], $userIds['denis'], 1],
            [$videoIds[0], $userIds['olga'], 1],
            [$videoIds[1], $userIds['olga'], 1],
            [$videoIds[1], $userIds['admin'], 1],
            [$videoIds[2], $userIds['denis'], 1],
            [$videoIds[2], $userIds['admin'], 1],
            [$videoIds[3], $userIds['olga'], 1],
            [$videoIds[3], $userIds['admin'], -1],
        ];
        foreach ($reactions as [$vid, $uid, $val]) {
            $insertReaction->execute([':video_id' => $vid, ':user_id' => $uid, ':reaction' => $val]);
        }

        // Тестовые комментарии
        $insertComment = $pdo->prepare(
            'INSERT INTO comments (video_id, user_id, body, created_at) VALUES (:video_id, :user_id, :body, :created_at)'
        );
        $comments = [
            [$videoIds[0], $userIds['denis'], 'Зернистость и холодные тени на льду получились выразительно. Подскажите, какой объектив брали?', '-9 days'],
            [$videoIds[0], $userIds['admin'], 'Редакция добавила ролик в избранное недели. Очень сильный звук ветра.', '-7 days'],
            [$videoIds[1], $userIds['olga'], 'После вашего разбора наконец перестала передерживать воду в бане. Спасибо за чёткий хронометраж.', '-6 days'],
            [$videoIds[2], $userIds['denis'], 'Живое эхо от воды прямо передаёт атмосферу Питера. Отличный дубль.', '-4 days'],
            [$videoIds[3], $userIds['olga'], 'Кадр со встречными фарами отличный. Хорошо, что предупредили о стробоскопе.', '-3 days'],
            [$videoIds[5], $userIds['admin'], 'Ролик снят с показа: площадка не допускает публикации опасных действий на закрытых объектах.', '-1 days'],
        ];
        foreach ($comments as [$vid, $uid, $body, $when]) {
            $insertComment->execute([
                ':video_id' => $vid,
                ':user_id' => $uid,
                ':body' => $body,
                ':created_at' => date('Y-m-d H:i:s', strtotime($when)),
            ]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}
