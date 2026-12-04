<?php
require_once 'config/db.php';

$isArtifactDetailFragment = isset($_GET['fragment']) && $_GET['fragment'] === '1';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    if ($isArtifactDetailFragment) {
        http_response_code(400);
        exit;
    }
    header("Location: artifacts.php");
    exit;
}

$hasCategoriesTable = $conn->query("SHOW TABLES LIKE 'categories'");
if ($hasCategoriesTable && $hasCategoriesTable->num_rows > 0
    && museum_has_column($conn, 'artifacts', 'category_id')) {
    $result = $conn->query("SELECT a.*, c.name as category_name
                            FROM artifacts a
                            LEFT JOIN categories c ON a.category_id = c.id
                            WHERE a.id = $id");
} else {
    $result = $conn->query("SELECT a.*, NULL AS category_name
                            FROM artifacts a
                            WHERE a.id = $id");
}

if ($result->num_rows === 0) {
    if ($isArtifactDetailFragment) {
        http_response_code(404);
        exit;
    }
    header("Location: artifacts.php");
    exit;
}
$a = $result->fetch_assoc();
$page_title = htmlspecialchars($a['name']) . ' - Bảo Tàng Khmer';
$shareScheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
$sharePath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$artifactShareUrl = $shareScheme . $_SERVER['HTTP_HOST'] . $sharePath . '?id=' . (int)$a['id'];
if (!$isArtifactDetailFragment) {
    include 'includes/header.php';
}
?>

<!-- Breadcrumb -->
<?php if (!$isArtifactDetailFragment): ?>
<div style="background:#fdf6e3; border-bottom: 1px solid #e8d5a0; padding: 12px 0;">
    <div class="container">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="artifacts.php" class="text-warning text-decoration-none">Hiện vật</a></li>
                <li class="breadcrumb-item active" data-machine-translate><?= htmlspecialchars($a['name']) ?></li>
            </ol>
        </nav>
    </div>
</div>
<?php endif; ?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-10" id="artifactDetailContent">
            <!-- KHUNG 1: HÌNH ẢNH Ở PHÍA TRÊN -->
            <div class="card border-0 shadow-sm mb-4 overflow-hidden">
                <div class="card-body p-0 text-center" style="background:#fdf6e3;">
                    <?php if (!empty($a['image']) && file_exists("uploads/artifacts/" . $a['image'])): ?>
                        <?php
                        $artifactImagePath = 'uploads/artifacts/' . $a['image'];
                        $artifactImageAlt = htmlspecialchars($a['name'], ENT_QUOTES, 'UTF-8');
                        ?>
                        <button type="button" class="artifact-detail-image-zoom"
                                data-artifact-image-zoom
                                data-image-source="<?= htmlspecialchars($artifactImagePath, ENT_QUOTES, 'UTF-8') ?>"
                                data-image-alt="<?= $artifactImageAlt ?>"
                                aria-label="Phóng to ảnh"
                                data-machine-translate-attribute="aria-label">
                            <img src="<?= htmlspecialchars($artifactImagePath, ENT_QUOTES, 'UTF-8') ?>"
                                 class="img-fluid artifact-detail-modal-image"
                                 style="display:block;width:auto;max-width:100%;max-height:550px;margin:0 auto;object-fit:contain;"
                                 alt="<?= $artifactImageAlt ?>" data-machine-translate-attribute="alt">
                            <span class="artifact-image-zoom-hint" aria-hidden="true"><i class="fas fa-expand"></i></span>
                        </button>
                    <?php else: ?>
                        <div class="d-flex align-items-center justify-content-center w-100"
                             style="height:450px; background:linear-gradient(135deg,#f0e0a0,#e8c96a);">
                            <i class="fas fa-landmark fa-5x" style="color:#C8961E;opacity:0.5"></i>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Mô tả chi tiết đặt ngay dưới ảnh để thuận tiện khi xem trên điện thoại -->
            <div class="card border-0 shadow-sm p-4 mb-4 text-start">
                <h5 class="fw-bold text-center mb-3" style="color:#C8961E; border-bottom: 2px solid #C8961E; padding-bottom:8px;">
                    Mô tả chi tiết
                </h5>
                <p class="text-muted lh-lg mb-0" data-machine-translate style="text-align:justify;white-space:pre-line;">
                    <?= htmlspecialchars($a['description'] ?? 'Chưa có mô tả.', ENT_QUOTES, 'UTF-8') ?>
                </p>
            </div>

            <!-- KHUNG 2: THÔNG TIN CHI TIẾT Ở PHÍA DƯỚI -->
            <div class="card border-0 shadow-sm p-4 text-center artifact-detail-modal-info" style="background:#fff;">

                <!-- Danh mục badge -->
                <?php if (!empty($a['category_name'])): ?>
                <div>
                    <span class="badge mb-3 px-3 py-2 d-inline-block" style="background:#C8961E; font-size:0.85rem;">
                        <i class="fas fa-tag me-1"></i><span data-machine-translate><?= htmlspecialchars($a['category_name']) ?></span>
                    </span>
                </div>
                <?php endif; ?>

                <!-- Tên hiện vật -->
                <h2 class="fw-bold mb-4" data-machine-translate><?= htmlspecialchars($a['name']) ?></h2>

                <!-- Thông tin tóm tắt -->
                <div class="row g-3 mb-4 justify-content-center">
                    <?php if (!empty($a['origin'])): ?>
                    <div class="col-md-4 col-sm-12">
                        <div class="p-3 rounded h-100 text-center" style="background:#fdf6e3;border-top:4px solid #C8961E;">
                            <small class="text-muted d-block"><i class="fas fa-map-marker-alt text-warning me-1"></i>Nguồn gốc</small>
                            <strong data-machine-translate><?= htmlspecialchars($a['origin']) ?></strong>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($a['period'])): ?>
                    <div class="col-md-4 col-sm-12">
                        <div class="p-3 rounded h-100 text-center" style="background:#fdf6e3;border-top:4px solid #C8961E;">
                            <small class="text-muted d-block"><i class="fas fa-history text-warning me-1"></i>Thời kỳ</small>
                            <strong data-machine-translate><?= htmlspecialchars($a['period']) ?></strong>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php
                    $statusLabels = [
                        'normal' => 'Bình thường',
                        'monitoring' => 'Cần theo dõi',
                        'damaged' => 'Bị hư hỏng',
                        'restoring' => 'Đang phục hồi',
                        'danger' => 'Nguy cơ xuống cấp',
                    ];
                    $status = $a['deterioration_status'] ?? 'normal';
                    ?>
                    <?php if ($status !== 'normal'): ?>
                    <div class="col-md-4 col-sm-12">
                        <div class="p-3 rounded h-100 text-center" style="background:#fdf6e3;border-top:4px solid #C8961E;">
                            <small class="text-muted d-block"><i class="fas fa-heart-pulse text-warning me-1"></i>Tình trạng</small>
                            <strong data-machine-translate><?= htmlspecialchars($statusLabels[$status] ?? 'Cần kiểm tra', ENT_QUOTES, 'UTF-8') ?></strong>
                            <?php if (!empty($a['deterioration_note'])): ?>
                                <div class="small text-muted mt-2" data-machine-translate><?= htmlspecialchars($a['deterioration_note'], ENT_QUOTES, 'UTF-8') ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Chia sẻ hiện vật -->
                <div class="d-flex justify-content-end align-items-center flex-wrap gap-2 pt-3 border-top artifact-share-actions"
                     data-artifact-share-actions>
                        <span class="text-muted small" data-machine-translate>Chia sẻ:</span>
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($artifactShareUrl) ?>"
                           target="_blank" rel="noopener noreferrer"
                           aria-label="Chia sẻ lên Facebook" data-machine-translate-attribute="aria-label"
                           class="btn btn-sm btn-primary text-white d-inline-flex align-items-center justify-content-center"
                           style="width: 36px; height: 36px; padding: 0; border-radius: 6px;">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <button type="button" class="btn btn-sm btn-dark text-white d-inline-flex align-items-center justify-content-center"
                                data-tiktok-share
                                data-share-url="<?= htmlspecialchars($artifactShareUrl, ENT_QUOTES, 'UTF-8') ?>"
                                data-share-title="<?= htmlspecialchars($a['name'], ENT_QUOTES, 'UTF-8') ?>"
                                aria-label="Chia sẻ lên TikTok" data-machine-translate-attribute="aria-label"
                                style="width: 36px; height: 36px; padding: 0; border-radius: 6px;">
                            <i class="fab fa-tiktok" aria-hidden="true" style="text-shadow:-1px 0 #25f4ee,1px 0 #fe2c55;"></i>
                        </button>
                        <span class="visually-hidden" data-tiktok-share-status role="status" aria-live="polite"></span>
                </div>

            </div>

        </div>
    </div>
</div>

<?php if (!$isArtifactDetailFragment): ?>
    <?php include 'includes/artifact-image-zoom.php'; ?>
    <?php include 'includes/footer.php'; ?>
<?php endif; ?>