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

$message = '';
$messageType = 'success';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $stmt = null;
    $transactionStarted = false;
    try {
        $uploadedImage = admin_upload_image('intro_image_file', 'museum-intro');
        $imagePath = $uploadedImage === null
            ? $settings['intro_image']
            : 'uploads/museum-intro/' . $uploadedImage;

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
        error_log('Could not save museum introduction settings: ' . $error->getMessage());
        $message = $error->getMessage();
        $messageType = 'danger';
    }
}

if (($_GET['msg'] ?? '') === 'saved') {
    $message = 'Đã cập nhật ảnh và thuyết minh đầu trang.';
}

$introImagePath = str_replace('\\', '/', trim((string) $settings['intro_image']));
$hasIntroImage = preg_match('#^(?:images|uploads/museum-intro)/[A-Za-z0-9._-]+\.(jpg|jpeg|png|gif|webp)$#i', $introImagePath)
    && is_file(dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $introImagePath));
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
    .museum-intro-image-preview {
        display: block;
        width: 100%;
        max-width: 520px;
        height: clamp(180px, 25vw, 280px);
        margin-top: .9rem;
        border: 3px solid #fff;
        border-radius: 14px;
        background: #f0e7d2;
        object-fit: cover;
        box-shadow: 0 8px 20px rgba(60,43,10,.12);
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
                    <div class="form-text" data-machine-translate>Chỉ chấp nhận JPG, PNG, GIF hoặc WEBP, tối đa 5 MB. Để trống để giữ ảnh hiện tại.</div>
                    <?php if ($hasIntroImage): ?>
                        <img class="museum-intro-image-preview" src="../<?= htmlspecialchars($introImagePath, ENT_QUOTES, 'UTF-8') ?>"
                             alt="Ảnh đầu trang hiện tại">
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
