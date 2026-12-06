<?php
function admin_csrf_token(): string
{
    if (empty($_SESSION['admin_csrf_token'])) {
        $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['admin_csrf_token'];
}

function admin_verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(admin_csrf_token(), $token)) {
        http_response_code(400);
        exit('Yêu cầu không hợp lệ. Vui lòng tải lại trang và thử lại.');
    }
}

function admin_upload_image(string $field, string $folder): ?string
{
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    return admin_store_uploaded_image($_FILES[$field], $folder);
}

function admin_upload_images(string $field, string $folder, int $maximumFiles = 10): array
{
    if (!isset($_FILES[$field])) {
        return [];
    }

    $upload = $_FILES[$field];
    if (!is_array($upload['error'] ?? null)) {
        throw new RuntimeException('Danh sách ảnh tải lên không hợp lệ.');
    }

    $files = [];
    foreach ($upload['error'] as $index => $error) {
        if ($error === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $files[] = [
            'name' => $upload['name'][$index] ?? '',
            'type' => $upload['type'][$index] ?? '',
            'tmp_name' => $upload['tmp_name'][$index] ?? '',
            'error' => $error,
            'size' => $upload['size'][$index] ?? 0,
        ];
    }
    if (count($files) > $maximumFiles) {
        throw new RuntimeException('Mỗi lần chỉ có thể tải lên tối đa ' . $maximumFiles . ' ảnh.');
    }

    $filenames = [];
    try {
        foreach ($files as $file) {
            $filenames[] = admin_store_uploaded_image($file, $folder);
        }
    } catch (RuntimeException $exception) {
        foreach ($filenames as $filename) {
            $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads'
                . DIRECTORY_SEPARATOR . $folder . DIRECTORY_SEPARATOR . $filename;
            if (is_file($path) && !unlink($path)) {
                error_log('Could not remove incomplete uploaded image: ' . $path);
            }
        }
        throw $exception;
    }

    return $filenames;
}

function admin_store_uploaded_image(array $upload, string $folder): string
{
    if ($upload['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Tải ảnh lên thất bại. Vui lòng thử lại.');
    }
    if (!is_uploaded_file($upload['tmp_name']) || $upload['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Ảnh không hợp lệ hoặc lớn hơn 5 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($upload['tmp_name']);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Chỉ chấp nhận ảnh JPG, PNG, GIF hoặc WEBP.');
    }

    $directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads'
        . DIRECTORY_SEPARATOR . $folder;
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Không thể tạo thư mục lưu ảnh.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($upload['tmp_name'], $directory . DIRECTORY_SEPARATOR . $filename)) {
        throw new RuntimeException('Không thể lưu ảnh đã tải lên.');
    }

    return $filename;
}

function admin_upload_video(string $field): ?string
{
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $upload = $_FILES[$field];
    if ($upload['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Tải video lên thất bại. Vui lòng thử lại.');
    }
    if (!is_uploaded_file($upload['tmp_name']) || $upload['size'] > 50 * 1024 * 1024) {
        throw new RuntimeException('Video không hợp lệ hoặc lớn hơn 50 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($upload['tmp_name']);
    $extensions = [
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'video/ogg' => 'ogv',
    ];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Chỉ chấp nhận video MP4, WEBM hoặc OGV.');
    }

    $directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads'
        . DIRECTORY_SEPARATOR . 'videos';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Không thể tạo thư mục lưu video.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($upload['tmp_name'], $directory . DIRECTORY_SEPARATOR . $filename)) {
        throw new RuntimeException('Không thể lưu video đã tải lên.');
    }

    return 'uploads/videos/' . $filename;
}

function admin_upload_audio(string $field): ?string
{
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $upload = $_FILES[$field];
    if ($upload['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Tải tệp thuyết minh lên thất bại. Vui lòng thử lại.');
    }
    if (!is_uploaded_file($upload['tmp_name']) || $upload['size'] > 20 * 1024 * 1024) {
        throw new RuntimeException('Tệp thuyết minh không hợp lệ hoặc lớn hơn 20 MB.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($upload['tmp_name']);
    $extensions = [
        'audio/mpeg' => 'mp3',
        'audio/mp4' => 'm4a',
        'audio/x-m4a' => 'm4a',
        'audio/wav' => 'wav',
        'audio/x-wav' => 'wav',
        'audio/ogg' => 'ogg',
    ];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('Chỉ chấp nhận tệp thuyết minh MP3, M4A, WAV hoặc OGG.');
    }

    $directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads'
        . DIRECTORY_SEPARATOR . 'narration';
    if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
        throw new RuntimeException('Không thể tạo thư mục lưu tệp thuyết minh.');
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($upload['tmp_name'], $directory . DIRECTORY_SEPARATOR . $filename)) {
        throw new RuntimeException('Không thể lưu tệp thuyết minh đã tải lên.');
    }

    return 'uploads/narration/' . $filename;
}

function admin_image_src(?string $image, string $folder): ?string
{
    if ($image === null || trim($image) === '') {
        return null;
    }

    $image = trim($image);
    if (filter_var($image, FILTER_VALIDATE_URL)) {
        $scheme = strtolower((string) parse_url($image, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true) ? $image : null;
    }

    $path = ltrim(str_replace('\\', '/', $image), '/');
    if (in_array('..', explode('/', $path), true)) {
        return null;
    }

    $root = dirname(__DIR__);
    $filename = basename($path);
    $candidates = [
        $path,
        'uploads/' . $folder . '/' . $filename,
        'uploads/' . $filename,
        'images/' . $filename,
    ];
    foreach (array_unique($candidates) as $candidate) {
        $localPath = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $candidate);
        if (is_file($localPath)) {
            return '../' . implode('/', array_map('rawurlencode', explode('/', $candidate)));
        }
    }

    return null;
}

function admin_page_start(string $title): void
{
    $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
    ?>
    <!DOCTYPE html>
    <html lang="vi">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= $safeTitle ?> - Quản trị bảo tàng</title>
        <link rel="manifest" href="../manifest.json">
        <link rel="apple-touch-icon" href="../icons/icon-192.png">
        <link rel="icon" type="image/png" sizes="192x192" href="../icons/icon-192.png">
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
        <link rel="stylesheet" href="../includes/page-transition.css">
        <style>
            body { min-height: 100vh; background: #f8f5ee; }
            .admin-header { background: linear-gradient(135deg, #C8961E 0%, #a07010 100%); }
            .admin-main { max-width: 1320px; }
            .table img { width: 72px; height: 54px; object-fit: cover; border-radius: 6px; }
        </style>
    </head>
    <body>
        <header class="admin-header text-white py-3">
            <div class="container-fluid admin-main d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <span class="fw-bold fs-5"><?= $safeTitle ?></span>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <a href="index.php" class="btn btn-sm btn-outline-light">
                        <span data-machine-translate>Quay lại</span>
                    </a>
                    <div class="dropdown">
                        <button class="btn btn-sm btn-outline-light dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user-shield me-1"></i>Admin
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="change_password.php"><i class="fas fa-key me-2 text-warning"></i>Đổi mật khẩu</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="post" action="logout.php" class="m-0">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="dropdown-item" type="submit"><i class="fas fa-sign-out-alt me-2 text-warning"></i>Đăng xuất</button>
                                </form>
                            </li>
                        </ul>
                    </div>
                    <label class="visually-hidden" for="adminSiteLanguage">Chọn ngôn ngữ</label>
                    <select id="adminSiteLanguage" class="form-select form-select-sm w-auto" data-site-language aria-label="Chọn ngôn ngữ">
                        <option value="vi">Tiếng Việt</option>
                        <option value="en">English</option>
                        <option value="km">ភាសាខ្មែរ</option>
                    </select>
                </div>
            </div>
        </header>
    <?php
}

function admin_page_end(): void
{
    ?>
    <script>
    (() => {
        const fields = Array.from(document.querySelectorAll('[data-admin-localized-content]'));
        if (fields.length === 0) return;

        const notices = Array.from(document.querySelectorAll('[data-admin-localized-content-notice]'));
        const canonicalValues = new Map(fields.map(field => [field, field.value]));
        let activeLanguage = 'vi';

        fields.forEach(field => {
            field.addEventListener('input', () => {
                if (activeLanguage === 'vi') canonicalValues.set(field, field.value);
            });
        });

        window.addEventListener('museum-language-change', event => {
            activeLanguage = event.detail.language;
            const translatedView = activeLanguage !== 'vi';
            fields.forEach(field => {
                field.readOnly = translatedView;
            });
            notices.forEach(notice => {
                notice.hidden = !translatedView;
            });
        });

        new Set(fields.map(field => field.form).filter(Boolean)).forEach(form => {
            form.addEventListener('submit', () => {
                if (activeLanguage !== 'vi') {
                    fields.filter(field => field.form === form).forEach(field => {
                        field.value = canonicalValues.get(field);
                    });
                }
            });
        });
    })();
    </script>
    <script src="../includes/page-transition.js"
            data-icon-src="../images/khmer-lotus.svg"
            data-label="Đang chuyển trang..." defer></script>
    <script src="../includes/language.js" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    </body>
    </html>
    <?php
}
