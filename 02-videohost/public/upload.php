<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/auth.php';
require_once dirname(__DIR__) . '/src/videos.php';
require_once dirname(__DIR__) . '/src/layout.php';

$user = require_login('Чтобы загружать видеоролики, необходимо войти в аккаунт.');

$errors = [];
$old = [
    'title' => '',
    'description' => '',
    'category' => 'Документалистика',
    'age_18' => false,
];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $isAjax = (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest');

    // Если превышен post_max_size, PHP оставляет $_POST и $_FILES пустыми
    if (empty($_POST) && empty($_FILES) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $msg = 'Загружаемые файлы слишком велики для текущих лимитов сервера PHP.';
        if ($isAjax) {
            json_response(['ok' => false, 'error' => $msg], 413);
        }
        $errors[] = $msg;
    } else {
        if (!verify_csrf(request_csrf_token())) {
            $msg = 'Ошибка безопасности (неверный CSRF-токен). Обновите страницу и повторите.';
            if ($isAjax) {
                json_response(['ok' => false, 'error' => $msg], 403);
            }
            $errors[] = $msg;
        }

        $old['title'] = trim((string)($_POST['title'] ?? ''));
        $old['description'] = trim((string)($_POST['description'] ?? ''));
        $old['category'] = (string)($_POST['category'] ?? 'Документалистика');
        $old['age_18'] = !empty($_POST['age_18']);

        if (mb_strlen($old['title'], 'UTF-8') < 3 || mb_strlen($old['title'], 'UTF-8') > 120) {
            $errors[] = 'Название ролика должно содержать от 3 до 120 символов.';
        }
        if (mb_strlen($old['description'], 'UTF-8') > 3000) {
            $errors[] = 'Описание не должно превышать 3000 символов.';
        }
        if (!isset(CATEGORIES[$old['category']])) {
            $old['category'] = 'Документалистика';
        }

        $videoRes = ['ok' => false, 'error' => 'Выберите видеофайл.'];
        $thumbRes = ['ok' => true, 'filename' => null];

        if (empty($errors)) {
            $videoRes = save_uploaded_video($_FILES['video_file'] ?? []);
            if (!$videoRes['ok']) {
                $errors[] = $videoRes['error'];
            }
        }

        if (empty($errors) && isset($_FILES['thumbnail_file'])) {
            $thumbRes = save_uploaded_thumb($_FILES['thumbnail_file']);
            if (!$thumbRes['ok']) {
                // Откатываем уже загруженное видео, если обложка не прошла проверку
                if (!empty($videoRes['filename'])) {
                    @unlink(UPLOADS_DIR . DIRECTORY_SEPARATOR . basename($videoRes['filename']));
                }
                $errors[] = $thumbRes['error'];
            }
        }

        if (empty($errors)) {
            $status = $old['age_18'] ? 'age_18' : 'active';
            $reason = $old['age_18'] ? 'Автор указал возрастное ограничение 18+.' : '';

            $stmt = db()->prepare("
                INSERT INTO videos (
                    user_id, title, description, category, video_file, video_mime, file_size,
                    thumbnail_file, status, restriction_reason
                ) VALUES (
                    :user_id, :title, :description, :category, :video_file, :video_mime, :file_size,
                    :thumbnail_file, :status, :reason
                )
            ");
            $stmt->execute([
                ':user_id' => (int)$user['id'],
                ':title' => $old['title'],
                ':description' => $old['description'],
                ':category' => $old['category'],
                ':video_file' => $videoRes['filename'],
                ':video_mime' => $videoRes['mime'],
                ':file_size' => (int)$videoRes['size'],
                ':thumbnail_file' => $thumbRes['filename'],
                ':status' => $status,
                ':reason' => $reason,
            ]);
            $newId = (int)db()->lastInsertId();

            flash_set('success', 'Катушка загружена и добавлена в архив');
            if ($isAjax) {
                json_response(['ok' => true, 'video_id' => $newId, 'redirect' => '/watch.php?id=' . $newId], 201);
            }
            redirect('/watch.php?id=' . $newId);
        } elseif ($isAjax) {
            json_response(['ok' => false, 'error' => implode(' ', $errors)], 422);
        }
    }
}

render_header('Загрузить ролик', $user, 'upload');
?>

<section class="container page-section narrow-section">
    <div class="page-head">
        <div>
            <div class="hero-eyebrow mono">
                <span class="eyebrow-dot"></span>
                <span>Новая катушка</span>
            </div>
            <h1>Загрузка в архив</h1>
            <p class="muted">Форматы MP4, WebM и OGG размером до <?= e(format_filesize(MAX_VIDEO_SIZE)) ?>. Поддерживается потоковая перемотка</p>
        </div>
        <a href="/my-videos.php" class="btn btn-outline btn-sm">Мои ролики</a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger" role="alert">
            <ul class="error-list">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="alert alert-danger" id="uploadErrorBox" hidden></div>

    <form action="/upload.php" method="post" enctype="multipart/form-data" class="paper-box form-card" id="uploadForm">
        <?= csrf_field() ?>

        <div class="form-grid-2">
            <div class="form-group full">
                <label for="videoDropInput">Видеофайл <span class="req">*</span></label>
                <div class="dropzone" id="videoDropzone">
                    <input type="file" name="video_file" id="videoDropInput" accept=".mp4,.webm,.ogg,video/mp4,video/webm,video/ogg" required>
                    <div class="dropzone-content" id="videoDropText">
                        <div class="dropzone-icon">
                            <?= ui_icon('upload', 20) ?>
                        </div>
                        <strong>Перетащите файл сюда или нажмите для выбора</strong>
                        <span class="mono muted tiny">MP4 / WebM / OGG · до 50 МБ</span>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="title">Название <span class="req">*</span></label>
                <input type="text" name="title" id="title" minlength="3" maxlength="120" value="<?= e($old['title']) ?>" placeholder="Например: Утро на Неве, плёнка 16 мм" required>
            </div>

            <div class="form-group">
                <label for="category">Раздел <span class="req">*</span></label>
                <select name="category" id="category" required>
                    <?php foreach (CATEGORIES as $catKey => $catLabel): ?>
                        <option value="<?= e($catKey) ?>" <?= $old['category'] === $catKey ? 'selected' : '' ?>><?= e($catLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group full">
                <label for="description">Описание и технические заметки</label>
                <textarea name="description" id="description" rows="4" maxlength="3000" placeholder="Опишите сюжет, камеру, оптику или условия съёмки"><?= e($old['description']) ?></textarea>
            </div>

            <div class="form-group full">
                <label for="thumbInput">Постер / обложка (необязательно)</label>
                <div class="thumb-upload-row">
                    <input type="file" name="thumbnail_file" id="thumbInput" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                    <div class="thumb-preview" id="thumbPreview" hidden>
                        <img src="" alt="Предпросмотр обложки" id="thumbPreviewImg">
                    </div>
                </div>
                <span class="mono muted tiny">16:9 · JPG / PNG / WebP · до 5 МБ</span>
            </div>

            <div class="form-group full">
                <label class="checkbox-card">
                    <input type="checkbox" name="age_18" value="1" <?= $old['age_18'] ? 'checked' : '' ?>>
                    <span>
                        <strong>Пометить как 18+</strong>
                        <small class="muted">Перед показом зрителям откроется экран подтверждения возраста</small>
                    </span>
                </label>
            </div>
        </div>

        <div class="upload-progress" id="uploadProgress" hidden>
            <div class="progress-bar-track">
                <div class="progress-bar-fill" id="uploadProgressFill"></div>
            </div>
            <span class="mono small muted" id="uploadProgressLabel">Загрузка: 0%</span>
        </div>

        <div class="form-actions">
            <a href="/index.php" class="btn btn-outline">Отмена</a>
            <button type="submit" class="btn btn-primary" id="uploadSubmitBtn">Опубликовать в архив</button>
        </div>
    </form>
</section>

<?php render_footer(); ?>
