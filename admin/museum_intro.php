<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once 'admin_helpers.php';
check_admin_login();
$isEmbeddedEditor = isset($_GET['embed']) && $_GET['embed'] === '1';

if (!$conn->query("CREATE TABLE IF NOT EXISTS site_settings (
    setting_key VARCHAR(100) PRIMARY KEY,
    setting_value TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci")) {
    throw new RuntimeException('Không thể khởi tạo bảng cài đặt website: ' . $conn->error);
}

$defaults = [
    'intro_eyebrow' => 'Bảo tàng Văn hóa Dân tộc Khmer tỉnh Vĩnh Long',
    'intro_title' => 'Giới thiệu về bảo tàng',
    'intro_lead' => 'Nơi lưu giữ và giới thiệu những giá trị văn hóa đặc sắc của đồng bào Khmer.',
    'intro_image' => 'images/slide1.jpg',
    'intro_image_caption' => 'Bảo tàng Văn hóa Dân tộc Khmer tỉnh Vĩnh Long',
    'history_image' => '',
    'intro_history_title' => 'Lịch sử hình thành và sứ mệnh',
    'intro_history_first' => 'Bảo tàng được hình thành với mong muốn gìn giữ, nghiên cứu và giới thiệu di sản văn hóa Khmer Nam Bộ, để những giá trị truyền thống được trân trọng và tiếp nối qua các thế hệ.',
    'intro_history_second' => 'Thông qua các hiện vật và không gian trưng bày, khách tham quan có dịp tìm hiểu về đời sống, phong tục, tín ngưỡng, nghệ thuật và sự sáng tạo của cộng đồng Khmer. Bảo tàng cũng là điểm gặp gỡ giữa di sản với công chúng, góp phần lan tỏa tình yêu và ý thức gìn giữ bản sắc văn hóa dân tộc.',
    'intro_narration_mode' => 'speech',
    'intro_audio_vi' => '',
    'intro_audio_en' => '',
    'intro_audio_km' => '',
];
$settings = $defaults;
$result = $conn->query('SELECT setting_key, setting_value FROM site_settings');
if (!$result) {
    throw new RuntimeException('Không thể tải nội dung giới thiệu: ' . $conn->error);
}
while ($row = $result->fetch_assoc()) {
    if (array_key_exists($row['setting_key'], $settings)) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
}

$audioLanguageLabels = [
    'vi' => 'Tiếng Việt',
    'en' => 'English',
    'km' => 'ភាសាខ្មែរ',
];
$narrationAudio = [];
foreach ($audioLanguageLabels as $languageCode => $languageLabel) {
    $audioPath = trim((string) $settings['intro_audio_' . $languageCode]);
    $narrationAudio[$languageCode] = preg_match(
        '#^uploads/narration/[a-f0-9]{32}\.(mp3|m4a|wav|ogg)$#i',
        $audioPath
    ) && is_file(dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $audioPath))
        ? $audioPath
        : '';
}

$mediaTypeColumn = $conn->query("SHOW COLUMNS FROM `media` LIKE 'table'");
$hasMediaTypeColumn = $mediaTypeColumn && $mediaTypeColumn->num_rows > 0;

$message = '';
$messageType = 'success';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $stmt = null;
    $transactionStarted = false;
    $uploadedSpaceImagePaths = [];
    try {
        $uploadedImage = admin_upload_image('intro_image_file', 'museum-intro');
        $imagePath = $uploadedImage === null
            ? $settings['intro_image']
            : 'uploads/museum-intro/' . $uploadedImage;

        $spaceImageUploads = $_FILES['museum_space_images'] ?? null;
        if ($spaceImageUploads !== null) {
            $uploadErrors = $spaceImageUploads['error'] ?? null;
            $temporaryNames = $spaceImageUploads['tmp_name'] ?? null;
            $uploadSizes = $spaceImageUploads['size'] ?? null;
            if (!is_array($uploadErrors) || !is_array($temporaryNames) || !is_array($uploadSizes)) {
                throw new RuntimeException('Danh sách ảnh không hợp lệ.');
            }

            $selectedSpaceImageCount = 0;
            foreach ($uploadErrors as $uploadError) {
                if ($uploadError !== UPLOAD_ERR_NO_FILE) {
                    $selectedSpaceImageCount++;
                }
            }
            if ($selectedSpaceImageCount > 10) {
                throw new RuntimeException('Mỗi lần chỉ có thể thêm tối đa 10 ảnh không gian.');
            }
            if ($selectedSpaceImageCount > 0 && !$hasMediaTypeColumn) {
                throw new RuntimeException('Cơ sở dữ liệu hiện tại chưa hỗ trợ lưu nhiều ảnh không gian.');
            }

            $singleUploadField = '_museum_space_image_upload';
            $previousUpload = $_FILES[$singleUploadField] ?? null;
            try {
                foreach ($uploadErrors as $index => $uploadError) {
                    if ($uploadError === UPLOAD_ERR_NO_FILE) {
                        continue;
                    }
                    $temporaryName = $temporaryNames[$index] ?? null;
                    $uploadSize = $uploadSizes[$index] ?? null;
                    if (!is_string($temporaryName) || !is_numeric($uploadSize)) {
                        throw new RuntimeException('Thông tin ảnh tải lên không hợp lệ.');
                    }

                    $_FILES[$singleUploadField] = [
                        'error' => $uploadError,
                        'tmp_name' => $temporaryName,
                        'size' => (int) $uploadSize,
                    ];
                    $spaceImageFilename = admin_upload_image($singleUploadField, 'museum-spaces');
                    if ($spaceImageFilename !== null) {
                        $uploadedSpaceImagePaths[] = 'uploads/museum-spaces/' . $spaceImageFilename;
                    }
                }
            } finally {
                if ($previousUpload === null) {
                    unset($_FILES[$singleUploadField]);
                } else {
                    $_FILES[$singleUploadField] = $previousUpload;
                }
            }
        }

        $narrationMode = $_POST['intro_narration_mode'] ?? null;
        if (!is_string($narrationMode) || !in_array($narrationMode, ['speech', 'audio'], true)) {
            throw new RuntimeException('Vui lòng chọn hình thức thuyết minh hợp lệ.');
        }

        $settingValues = [
            'intro_image' => $imagePath,
            'intro_narration_mode' => $narrationMode,
        ];
        foreach ($audioLanguageLabels as $languageCode => $languageLabel) {
            $uploadedAudio = admin_upload_audio('intro_audio_file_' . $languageCode);
            if ($uploadedAudio !== null) {
                $narrationAudio[$languageCode] = $uploadedAudio;
            }
            $settingValues['intro_audio_' . $languageCode] = $narrationAudio[$languageCode];
        }

        if (!$conn->begin_transaction()) {
            throw new RuntimeException('Không thể bắt đầu lưu cài đặt giới thiệu: ' . $conn->error);
        }
        $transactionStarted = true;
        $stmt = $conn->prepare(
            'INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        if (!$stmt) {
            throw new RuntimeException('Không thể chuẩn bị lưu nội dung giới thiệu: ' . $conn->error);
        }
        $settingKey = '';
        $settingValue = '';
        if (!$stmt->bind_param('ss', $settingKey, $settingValue)) {
            throw new RuntimeException('Không thể liên kết dữ liệu cài đặt giới thiệu: ' . $stmt->error);
        }
        foreach ($settingValues as $settingKey => $settingValue) {
            if (!$stmt->execute()) {
                throw new RuntimeException('Không thể lưu nội dung giới thiệu: ' . $stmt->error);
            }
        }
        $stmt->close();
        $stmt = null;

        if ($uploadedSpaceImagePaths !== []) {
            $stmt = $conn->prepare(
                'INSERT INTO media (`table`, content, url) VALUES (?, ?, ?)'
            );
            if (!$stmt) {
                throw new RuntimeException('Không thể chuẩn bị lưu ảnh không gian: ' . $conn->error);
            }
            $mediaSection = 'museum_spaces';
            $spaceImageCaption = 'Không gian tại bảo tàng';
            $spaceImagePath = '';
            if (!$stmt->bind_param('sss', $mediaSection, $spaceImageCaption, $spaceImagePath)) {
                throw new RuntimeException('Không thể liên kết ảnh không gian: ' . $stmt->error);
            }
            foreach ($uploadedSpaceImagePaths as $spaceImagePath) {
                if (!$stmt->execute()) {
                    throw new RuntimeException('Không thể lưu ảnh không gian: ' . $stmt->error);
                }
            }
            $stmt->close();
            $stmt = null;
        }

        if (!$conn->commit()) {
            throw new RuntimeException('Không thể hoàn tất lưu nội dung giới thiệu: ' . $conn->error);
        }
        $transactionStarted = false;
        header('Location: museum_intro.php?msg=saved' . ($isEmbeddedEditor ? '&embed=1' : ''));
        exit();
    } catch (RuntimeException $error) {
        if ($stmt instanceof mysqli_stmt) {
            $stmt->close();
        }
        if ($transactionStarted) {
            $conn->rollback();
        }
        foreach ($uploadedSpaceImagePaths as $spaceImagePath) {
            $spaceImageFile = dirname(__DIR__) . DIRECTORY_SEPARATOR
                . str_replace('/', DIRECTORY_SEPARATOR, $spaceImagePath);
            if (is_file($spaceImageFile) && !unlink($spaceImageFile)) {
                error_log('Could not remove unreferenced museum space image: ' . $spaceImageFile);
            }
        }
        error_log('Could not save museum introduction settings: ' . $error->getMessage());
        $message = $error->getMessage();
        $messageType = 'danger';
    }
}

if (($_GET['msg'] ?? '') === 'saved') {
    $message = 'Đã lưu cài đặt ảnh và thuyết minh bảo tàng.';
}

$introImagePath = str_replace('\\', '/', trim((string) $settings['intro_image']));
$hasIntroImage = preg_match('#^(?:images|uploads/museum-intro)/[A-Za-z0-9._-]+\.(jpg|jpeg|png|gif|webp)$#i', $introImagePath)
    && is_file(dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $introImagePath));
$museumSpaceImages = [];
if ($hasMediaTypeColumn) {
    $spaceImagesResult = $conn->query(
        "SELECT id, content, url FROM media WHERE `table` = 'museum_spaces' ORDER BY id ASC"
    );
    if (!$spaceImagesResult) {
        throw new RuntimeException('Không thể tải danh sách ảnh không gian: ' . $conn->error);
    }
    while ($spaceImage = $spaceImagesResult->fetch_assoc()) {
        $spaceImagePath = str_replace('\\', '/', trim((string) $spaceImage['url']));
        if (preg_match('#^uploads/museum-spaces/[a-f0-9]{32}\.(?:jpg|png|gif|webp)$#i', $spaceImagePath)
            && is_file(dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $spaceImagePath))) {
            $spaceImage['url'] = $spaceImagePath;
            $museumSpaceImages[] = $spaceImage;
        }
    }
}
admin_page_start('Chỉnh sửa ảnh đầu trang và thuyết minh');
?>
<style>
    <?php if ($isEmbeddedEditor): ?>
    body { min-height: 0; background: transparent; }
    .admin-header, #museumPageTransition { display: none !important; }
    .museum-intro-admin { max-width: none !important; padding-top: .75rem !important; padding-bottom: .75rem !important; }
    <?php endif; ?>
    .museum-intro-admin {
        max-width: 1180px;
    }
    .museum-intro-editor {
        overflow: hidden;
        border: 1px solid rgba(160,112,16,.18) !important;
        border-radius: 20px;
        background: #fff;
        box-shadow: 0 12px 30px rgba(60,43,10,.10) !important;
    }
    .museum-intro-editor-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 1rem clamp(1rem, 3vw, 1.75rem);
        border-bottom: 1px solid rgba(160,112,16,.16);
        background: linear-gradient(120deg, #fffdfa, #f8f1df);
        color: #302817;
        font-size: 1.05rem;
        font-weight: 800;
    }
    .museum-intro-editor-header i {
        color: #a07010;
    }
    .museum-intro-editor .card-body {
        padding: clamp(1rem, 3vw, 1.75rem);
    }
    .museum-intro-editor .form-label {
        color: #403821;
        font-weight: 700;
    }
    .museum-intro-editor .form-control,
    .museum-intro-editor .form-select {
        min-height: 46px;
        border-color: rgba(160,112,16,.28);
        border-radius: 11px;
        background-color: #fff;
    }
    .museum-intro-editor .form-control:focus,
    .museum-intro-editor .form-select:focus {
        border-color: #c8961e;
        box-shadow: 0 0 0 .2rem rgba(200,150,30,.16);
    }
    .museum-intro-editor .form-text {
        color: #756b58;
        line-height: 1.55;
    }
    .museum-intro-image-field {
        padding: 1rem;
        border: 1px solid rgba(160,112,16,.16);
        border-radius: 16px;
        background: #fbf8f2;
    }
    .museum-space-upload {
        padding: .8rem;
        border: 1px dashed rgba(160,112,16,.42);
        border-radius: 14px;
        background: linear-gradient(120deg, #fffdfa, #f8f1df);
    }
    .museum-space-upload-trigger {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        min-height: 64px;
        margin: 0;
        padding: .7rem .85rem;
        border: 1px solid rgba(160,112,16,.14);
        border-radius: 11px;
        background: #fff;
        color: #403821;
        cursor: pointer;
        transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease;
    }
    .museum-space-upload-trigger:hover {
        transform: translateY(-1px);
        border-color: #c8961e;
        box-shadow: 0 5px 14px rgba(160,112,16,.12);
    }
    .museum-space-upload input:focus-visible + .museum-space-upload-trigger {
        outline: 3px solid rgba(200,150,30,.35);
        outline-offset: 2px;
    }
    .museum-space-upload.is-disabled .museum-space-upload-trigger {
        cursor: not-allowed;
        opacity: .6;
    }
    .museum-space-upload-copy {
        display: grid;
        min-width: 0;
        gap: .15rem;
    }
    .museum-space-upload-title {
        font-weight: 800;
    }
    .museum-space-upload-hint,
    .museum-space-upload-summary {
        color: #756b58;
        font-size: .82rem;
    }
    .museum-space-upload-action {
        display: inline-flex;
        flex: 0 0 auto;
        align-items: center;
        gap: .4rem;
        padding: .55rem .85rem;
        border-radius: 999px;
        background: #294631;
        color: #fff;
        font-size: .85rem;
        font-weight: 700;
    }
    .museum-space-upload-summary {
        margin: .55rem .2rem 0;
    }
    .museum-intro-image-preview {
        display: block;
        width: 100%;
        max-width: 420px;
        height: clamp(170px, 22vw, 230px);
        margin-top: .9rem;
        border: 3px solid #fff;
        border-radius: 14px;
        background: #f0e7d2;
        object-fit: cover;
        box-shadow: 0 8px 20px rgba(60,43,10,.12);
    }
    .museum-spaces-admin-gallery {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
        gap: .75rem;
        margin-top: 1rem;
    }
    .museum-space-selected-gallery {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(92px, 1fr));
        gap: .55rem;
        max-width: 760px;
        margin-top: .65rem;
    }
    .museum-space-selected-gallery figure {
        position: relative;
        overflow: hidden;
        min-width: 0;
        margin: 0;
        border: 1px solid rgba(160,112,16,.16);
        border-radius: 10px;
        background: #fff;
        box-shadow: 0 3px 9px rgba(60,43,10,.06);
    }
    .museum-space-selected-gallery img {
        display: block;
        width: 100%;
        aspect-ratio: 4 / 3;
        object-fit: cover;
    }
    .museum-space-selected-gallery figcaption {
        overflow: hidden;
        padding: .3rem 1.8rem .3rem .4rem;
        color: #756b58;
        font-size: .7rem;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .museum-space-preview-remove {
        position: absolute;
        top: .3rem;
        right: .3rem;
        display: grid;
        width: 1.5rem;
        height: 1.5rem;
        place-items: center;
        padding: 0;
        border: 0;
        border-radius: 50%;
        background: rgba(41,70,49,.92);
        color: #fff;
        font-size: .72rem;
        line-height: 1;
    }
    .museum-space-preview-remove:hover,
    .museum-space-preview-remove:focus-visible {
        background: #a07010;
    }
    .museum-spaces-admin-gallery figure {
        overflow: hidden;
        margin: 0;
        border: 1px solid rgba(160,112,16,.16);
        border-radius: 12px;
        background: #fff;
    }
    .museum-spaces-admin-gallery img {
        display: block;
        width: 100%;
        aspect-ratio: 4 / 3;
        object-fit: cover;
    }
    .museum-spaces-admin-gallery figcaption {
        padding: .4rem .55rem;
        color: #756b58;
        font-size: .75rem;
        text-align: center;
    }
    .museum-intro-editor .card-footer {
        padding: 1rem clamp(1rem, 3vw, 1.75rem);
        border-top: 1px solid rgba(160,112,16,.14);
        background: #fffdfa !important;
    }
    .museum-intro-editor .btn-warning {
        min-height: 44px;
        padding: .6rem 1.2rem;
        border-color: #c8961e;
        border-radius: 999px;
        background: #c8961e;
        box-shadow: 0 5px 14px rgba(160,112,16,.2);
        font-weight: 700;
    }
    .museum-intro-editor .btn-warning:hover {
        border-color: #a07010;
        background: #a07010;
    }
    .museum-intro-editor audio {
        width: min(100%, 480px);
    }
    @media (max-width: 575.98px) {
        .museum-intro-image-preview {
            height: 190px;
        }
    }
</style>

<main class="container-fluid admin-main museum-intro-admin py-4">
    <?php if ($message !== ''): ?>
        <div class="alert alert-<?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8') ?>">
            <span data-machine-translate><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="card border-0 shadow-sm museum-intro-editor">
        <div class="card-header museum-intro-editor-header">
            <span><i class="fas fa-image me-2" aria-hidden="true"></i><span data-machine-translate>Ảnh và thuyết minh bảo tàng</span></span>
            <span class="badge rounded-pill text-bg-light border" data-machine-translate>Trang chủ</span>
        </div>
        <div class="card-body">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
            <div class="row g-3">
                <div class="col-12 museum-intro-image-field">
                    <label class="form-label" for="intro_image_file" data-machine-translate>Ảnh đầu trang</label>
                    <input class="form-control" id="intro_image_file" name="intro_image_file" type="file" accept="image/jpeg,image/png,image/gif,image/webp">
                    <div class="form-text" data-machine-translate>
                        Mục này chỉ đổi một ảnh đầu trang. Muốn thêm nhiều ảnh vào thanh trượt, dùng mục không gian bảo tàng bên dưới. JPG, PNG, GIF hoặc WEBP, tối đa 5 MB.
                    </div>
                    <img id="introImagePreview"
                         class="museum-intro-image-preview <?= $hasIntroImage ? '' : 'd-none' ?>"
                         src="<?= $hasIntroImage ? '../' . htmlspecialchars($introImagePath, ENT_QUOTES, 'UTF-8') : '' ?>"
                         data-saved-src="<?= $hasIntroImage ? '../' . htmlspecialchars($introImagePath, ENT_QUOTES, 'UTF-8') : '' ?>"
                         alt="Ảnh xem trước đầu trang">
                </div>
                <div class="col-12 museum-intro-image-field">
                    <div class="museum-space-upload <?= $hasMediaTypeColumn ? '' : 'is-disabled' ?>">
                        <input class="visually-hidden" id="museum_space_images" name="museum_space_images[]" type="file"
                               accept="image/jpeg,image/png,image/gif,image/webp" multiple
                               aria-describedby="museumSpaceUploadHint museumSpaceUploadSummary"
                               <?= $hasMediaTypeColumn ? '' : 'disabled' ?>>
                        <label class="museum-space-upload-trigger" for="museum_space_images">
                            <span class="museum-space-upload-copy">
                                <span class="museum-space-upload-title" data-machine-translate>Chọn tệp ảnh không gian bảo tàng</span>
                                <span class="museum-space-upload-hint" id="museumSpaceUploadHint" data-machine-translate>
                                    Giữ Ctrl để chọn nhiều ảnh hoặc bấm lại để thêm; tối đa 10 ảnh mỗi lần lưu, JPG, PNG, GIF hoặc WEBP, tối đa 5 MB mỗi ảnh.
                                </span>
                            </span>
                            <span class="museum-space-upload-action">
                                <i class="fas fa-folder-open" aria-hidden="true"></i>
                                <span data-machine-translate>Chọn ảnh</span>
                            </span>
                        </label>
                        <div class="museum-space-upload-summary" id="museumSpaceUploadSummary" role="status" aria-live="polite">
                            Chưa chọn ảnh
                        </div>
                        <div class="form-text mt-1" data-machine-translate>
                            Bấm Lưu thay đổi để thêm ảnh đã chọn vào thanh trượt trên trang chủ.
                        </div>
                        <div class="form-text mt-2 d-none" id="museumSpacePreviewHeading" data-machine-translate>
                            Ảnh xem trước, chưa lưu
                        </div>
                        <div class="museum-space-selected-gallery" id="museumSpaceSelectedGallery"></div>
                    </div>
                    <?php if (!$hasMediaTypeColumn): ?>
                        <div class="alert alert-warning mt-3 mb-0" role="status" data-machine-translate>
                            Cơ sở dữ liệu cũ chưa hỗ trợ nhóm ảnh không gian. Hãy dùng database.sql mới khi cài mới hoặc cập nhật cấu trúc media.table trước khi tải ảnh.
                        </div>
                    <?php elseif ($museumSpaceImages !== []): ?>
                        <div class="form-text mt-3">
                            <span data-machine-translate>Đã có</span>
                            <?= count($museumSpaceImages) ?>
                            <span data-machine-translate>ảnh không gian.</span>
                        </div>
                        <div class="museum-spaces-admin-gallery">
                            <?php foreach ($museumSpaceImages as $index => $spaceImage): ?>
                                <figure>
                                    <img src="../<?= htmlspecialchars($spaceImage['url'], ENT_QUOTES, 'UTF-8') ?>"
                                         alt="Ảnh không gian bảo tàng <?= $index + 1 ?>">
                                    <figcaption data-machine-translate>Ảnh không gian <?= $index + 1 ?></figcaption>
                                </figure>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-12 museum-intro-image-field">
                    <label class="form-label" for="intro_narration_mode" data-machine-translate>Hình thức thuyết minh</label>
                    <select class="form-select" id="intro_narration_mode" name="intro_narration_mode">
                        <option value="speech" data-machine-translate <?= $settings['intro_narration_mode'] === 'speech' ? 'selected' : '' ?>>Giọng đọc tự động theo ngôn ngữ trang</option>
                        <option value="audio" data-machine-translate <?= $settings['intro_narration_mode'] === 'audio' ? 'selected' : '' ?>>Tệp ghi âm riêng theo từng ngôn ngữ</option>
                    </select>
                    <div class="form-text" data-machine-translate>Khi chọn tệp ghi âm, trang chủ phát bản ghi theo ngôn ngữ khách chọn; nếu chưa có bản ghi, trang sẽ dùng giọng đọc tự động.</div>
                </div>
                <?php foreach ($audioLanguageLabels as $languageCode => $languageLabel): ?>
                    <div class="col-12 col-md-4 museum-intro-image-field">
                        <label class="form-label" for="intro_audio_file_<?= htmlspecialchars($languageCode, ENT_QUOTES, 'UTF-8') ?>">
                            <span data-machine-translate>Bản ghi thuyết minh</span> ·
                            <span lang="<?= htmlspecialchars($languageCode, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($languageLabel, ENT_QUOTES, 'UTF-8') ?></span>
                        </label>
                        <input class="form-control" id="intro_audio_file_<?= htmlspecialchars($languageCode, ENT_QUOTES, 'UTF-8') ?>"
                               name="intro_audio_file_<?= htmlspecialchars($languageCode, ENT_QUOTES, 'UTF-8') ?>" type="file"
                               accept="audio/mpeg,audio/mp4,audio/wav,audio/ogg,.mp3,.m4a,.wav,.ogg">
                        <div class="form-text" data-machine-translate>MP3, M4A, WAV hoặc OGG, tối đa 20 MB. Để trống để giữ bản ghi hiện tại.</div>
                        <?php if ($narrationAudio[$languageCode] !== ''): ?>
                            <audio class="mt-2" controls preload="none"
                                   src="../<?= htmlspecialchars($narrationAudio[$languageCode], ENT_QUOTES, 'UTF-8') ?>"></audio>
                        <?php else: ?>
                            <div class="form-text mt-2" data-machine-translate>Chưa có bản ghi cho ngôn ngữ này.</div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

          
        <div class="card-footer bg-white d-flex flex-wrap gap-2">
            <button class="btn btn-warning text-white" type="submit"><i class="fas fa-save me-1"></i><span data-machine-translate>Lưu thay đổi</span></button>
        </div>
    </form>
</main>
<script>
(() => {
    const introImageInput = document.getElementById('intro_image_file');
    const introImagePreview = document.getElementById('introImagePreview');
    const imageInput = document.getElementById('museum_space_images');
    const selectionSummary = document.getElementById('museumSpaceUploadSummary');
    const previewHeading = document.getElementById('museumSpacePreviewHeading');
    const selectedGallery = document.getElementById('museumSpaceSelectedGallery');
    let introPreviewUrl = '';
    let selectedPreviewUrls = [];
    let queuedSpaceFiles = [];
    const isImageFile = (file) => file.type.startsWith('image/')
        || /\.(jpe?g|png|gif|webp)$/i.test(file.name);
    const getFileKey = (file) => `${file.name}\u0000${file.size}\u0000${file.lastModified}`;

    if (introImageInput && introImagePreview) {
        introImageInput.addEventListener('change', () => {
            if (introPreviewUrl) {
                URL.revokeObjectURL(introPreviewUrl);
                introPreviewUrl = '';
            }
            const selectedFile = introImageInput.files && introImageInput.files[0];
            if (!selectedFile) {
                const savedImage = introImagePreview.dataset.savedSrc;
                introImagePreview.classList.toggle('d-none', !savedImage);
                if (savedImage) introImagePreview.src = savedImage;
                return;
            }
            if (!isImageFile(selectedFile)) {
                const savedImage = introImagePreview.dataset.savedSrc;
                introImagePreview.classList.toggle('d-none', !savedImage);
                if (savedImage) introImagePreview.src = savedImage;
                return;
            }
            introPreviewUrl = URL.createObjectURL(selectedFile);
            introImagePreview.src = introPreviewUrl;
            introImagePreview.classList.remove('d-none');
        });
    }

    if (!imageInput || !selectionSummary || !previewHeading || !selectedGallery) return;

    const renderSelectedSpaceImages = (limitReached = false) => {
        selectedPreviewUrls.forEach((previewUrl) => URL.revokeObjectURL(previewUrl));
        selectedPreviewUrls = [];
        selectedGallery.replaceChildren();
        previewHeading.classList.toggle('d-none', queuedSpaceFiles.length === 0);
        selectionSummary.textContent = queuedSpaceFiles.length === 0
            ? 'Chưa chọn ảnh'
            : `${queuedSpaceFiles.length} ảnh đã chọn${limitReached ? ' · đã đạt giới hạn 10 ảnh' : ''}`;

        queuedSpaceFiles.forEach((file, index) => {
            if (!isImageFile(file)) return;
            const previewUrl = URL.createObjectURL(file);
            selectedPreviewUrls.push(previewUrl);

            const card = document.createElement('figure');
            const image = document.createElement('img');
            image.src = previewUrl;
            image.alt = `Ảnh xem trước ${index + 1}`;
            const caption = document.createElement('figcaption');
            caption.textContent = file.name;
            caption.title = file.name;
            const removeButton = document.createElement('button');
            removeButton.type = 'button';
            removeButton.className = 'museum-space-preview-remove';
            removeButton.setAttribute('aria-label', `Bỏ ảnh ${index + 1} khỏi danh sách`);
            removeButton.innerHTML = '<i class="fas fa-times" aria-hidden="true"></i>';
            removeButton.addEventListener('click', () => {
                queuedSpaceFiles = queuedSpaceFiles.filter((_, fileIndex) => fileIndex !== index);
                syncSelectedSpaceFiles();
                renderSelectedSpaceImages();
            });

            card.append(image, caption, removeButton);
            selectedGallery.append(card);
        });
    };

    const syncSelectedSpaceFiles = () => {
        const transfer = new DataTransfer();
        queuedSpaceFiles.forEach((file) => transfer.items.add(file));
        imageInput.files = transfer.files;
    };

    imageInput.addEventListener('change', () => {
        const incomingFiles = Array.from(imageInput.files || []);
        const knownFiles = new Set(queuedSpaceFiles.map(getFileKey));
        let limitReached = false;

        incomingFiles.forEach((file) => {
            const fileKey = getFileKey(file);
            if (knownFiles.has(fileKey)) return;
            if (queuedSpaceFiles.length >= 10) {
                limitReached = true;
                return;
            }
            queuedSpaceFiles.push(file);
            knownFiles.add(fileKey);
        });

        syncSelectedSpaceFiles();
        renderSelectedSpaceImages(limitReached);
    });

    window.addEventListener('pagehide', () => {
        if (introPreviewUrl) URL.revokeObjectURL(introPreviewUrl);
        selectedPreviewUrls.forEach((previewUrl) => URL.revokeObjectURL(previewUrl));
    }, { once: true });
})();
</script>
<?php if ($isEmbeddedEditor): ?>
<script>
(() => {
    const reportHeight = () => {
        window.parent.postMessage({
            type: 'museum-intro-editor-height',
            height: document.documentElement.scrollHeight
        }, window.location.origin);
    };
    if ('ResizeObserver' in window) {
        new ResizeObserver(reportHeight).observe(document.documentElement);
    }
    window.addEventListener('load', reportHeight, { once: true });
    reportHeight();
})();
</script>
<?php endif; ?>
<?php admin_page_end(); ?>
