<?php
session_start();
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once 'admin_helpers.php';
check_admin_login();

$artifactId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$artifactId || $artifactId < 1) {
    http_response_code(400);
    exit('Mã hiện vật không hợp lệ.');
}

$artifactQuery = $conn->prepare('SELECT id, name FROM artifacts WHERE id = ?');
if (!$artifactQuery) {
    error_log('Could not prepare artifact QR lookup: ' . $conn->error);
    http_response_code(500);
    exit('Không thể tải thông tin hiện vật lúc này.');
}
$artifactQuery->bind_param('i', $artifactId);
if (!$artifactQuery->execute()) {
    error_log('Could not load artifact for QR: ' . $artifactQuery->error);
    $artifactQuery->close();
    http_response_code(500);
    exit('Không thể tải thông tin hiện vật lúc này.');
}
$artifact = $artifactQuery->get_result()->fetch_assoc();
$artifactQuery->close();

if (!$artifact) {
    http_response_code(404);
    exit('Không tìm thấy hiện vật.');
}

$host = $_SERVER['HTTP_HOST'] ?? '';
$scheme = !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off'
    ? 'https'
    : 'http';
$origin = $scheme . '://' . $host;
if ($host === '' || filter_var($origin, FILTER_VALIDATE_URL) === false) {
    http_response_code(400);
    exit('Không xác định được địa chỉ website để tạo mã QR.');
}

$scriptPath = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/admin/artifact_qr.php'));
$publicDirectory = dirname(dirname($scriptPath));
$publicDirectory = $publicDirectory === '/' || $publicDirectory === '.'
    ? ''
    : '/' . trim($publicDirectory, '/');
$artifactUrl = $origin . $publicDirectory . '/artifact_detail.php?id=' . (int) $artifact['id'];
$qrLanguages = [
    'vi' => ['label' => 'Tiếng Việt', 'alt' => 'Mã QR tiếng Việt'],
    'en' => ['label' => 'English', 'alt' => 'English QR code'],
    'km' => ['label' => 'ភាសាខ្មែរ', 'alt' => 'កូដ QR ភាសាខ្មែរ'],
];
$qrCodes = [];
foreach ($qrLanguages as $language => $languageDetails) {
    $localizedArtifactUrl = $artifactUrl . '&lang=' . rawurlencode($language);
    $qrServiceUrl = 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&format=png&data='
        . rawurlencode($localizedArtifactUrl);
    $qrCodes[] = [
        'label' => $languageDetails['label'],
        'alt' => $languageDetails['alt'],
        'url' => $qrServiceUrl,
    ];
}

admin_page_start('Mã QR hiện vật');
?>
<style>
    .qr-page { display: flex; min-height: 70vh; flex-direction: column; align-items: center; justify-content: center; gap: 1.5rem; }
    .qr-printable-frame {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: .75rem;
        width: min(100%, 960px);
        padding: 1.5rem;
        border: 2px solid #C8961E;
        border-radius: 12px;
        background: #fff;
        box-shadow: 0 8px 24px rgba(70, 53, 18, .12);
        text-align: center;
    }
    .qr-title { margin: 0; color: #514735; font-size: 1.1rem; font-weight: 700; }
    .qr-languages { display: grid; width: 100%; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10rem; }
    .qr-language {
        min-width: 0;
        padding: .75rem .5rem;
        border: 1px solid #dee2e6;
        border-radius: .5rem;
    }
    .qr-language-label { display: block; font-size: .9rem; font-weight: 600; }
    .qr-image { display: block; width: 180px; max-width: 100%; height: auto; margin: .5rem auto 0; image-rendering: pixelated; }
    @media print {
        @page { margin: 12mm; }
        body { min-height: 0 !important; }
        body * { visibility: hidden !important; }
        .qr-printable-frame, .qr-printable-frame * { visibility: visible !important; }
        .admin-header, .qr-print-button, .qr-back-button { display: none !important; }
        .admin-main.qr-page {
            height: 0 !important;
            min-height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .qr-printable-frame {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            min-width: 0;
            padding: 1rem;
            border: 2px solid #C8961E !important;
            border-radius: 10px;
            box-shadow: none;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .qr-image { width: 180px; max-width: 100%; }
    }
</style>
<main class="container admin-main qr-page py-4">
    <section class="qr-printable-frame">
        <h1 class="qr-title" data-machine-translate><?= htmlspecialchars($artifact['name'], ENT_QUOTES, 'UTF-8') ?></h1>
        <div class="qr-languages">
            <?php foreach ($qrCodes as $qrCode): ?>
                <div class="qr-language">
                    <span class="qr-language-label"><?= htmlspecialchars($qrCode['label'], ENT_QUOTES, 'UTF-8') ?></span>
                    <img class="qr-image"
                         src="<?= htmlspecialchars($qrCode['url'], ENT_QUOTES, 'UTF-8') ?>"
                         alt="<?= htmlspecialchars($qrCode['alt'], ENT_QUOTES, 'UTF-8') ?>">
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <div class="d-flex flex-wrap justify-content-center gap-2">
        <button class="btn btn-success qr-print-button" type="button" onclick="window.print()">
            <i class="fas fa-print me-1"></i>In mã QR
        </button>
        <a class="btn btn-outline-secondary qr-back-button" href="manage_content.php?type=artifacts">
            <i class="fas fa-arrow-left me-1"></i><span data-machine-translate>Quay lại hiện vật</span>
        </a>
    </div>
</main>
<?php admin_page_end(); ?>
