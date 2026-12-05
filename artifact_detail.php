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
    <main id="artifactDetailContent" class="artifact-detail-layout">
        <style>
            #artifactDetailContent {
                display: grid;
                grid-template-columns: minmax(0, 1.08fr) minmax(0, .92fr);
                align-items: start;
                gap: clamp(2rem, 5vw, 5rem);
                max-width: 1240px;
                margin: 0 auto;
            }
            .artifact-detail-visual {
                position: sticky;
                top: 2rem;
                min-width: 0;
            }
            #artifactDetailContent .artifact-detail-image-zoom {
                display: grid;
                min-height: min(68vh, 680px);
                place-items: center;
                border-radius: 1.1rem;
                background: linear-gradient(145deg, #f8f0df, #eee1c5);
            }
            #artifactDetailContent .artifact-detail-image-zoom img {
                width: 100%;
                max-height: 68vh;
                margin: 0;
                object-fit: contain;
            }
            .artifact-detail-placeholder {
                display: grid;
                min-height: min(68vh, 680px);
                place-items: center;
                border-radius: 1.1rem;
                background: linear-gradient(145deg, #f8f0df, #eee1c5);
                color: rgba(160, 112, 16, .45);
                font-size: 4rem;
            }
            .artifact-detail-copy { min-width: 0; padding: .5rem 0; }
            .artifact-detail-category {
                margin: 0 0 1rem;
                color: #a07010;
                font-size: .78rem;
                font-weight: 800;
                letter-spacing: .16em;
                text-transform: uppercase;
            }
            .artifact-detail-title {
                margin: 0;
                color: #241e14;
                font-size: clamp(2.2rem, 4vw, 3.8rem);
                font-weight: 850;
                letter-spacing: -.045em;
                line-height: 1.05;
                overflow-wrap: anywhere;
            }
            .artifact-detail-accent {
                width: 4rem;
                height: 3px;
                margin: 1rem 0 1.25rem;
                border-radius: 3px;
                background: #c8961e;
            }
            .artifact-detail-description h2 {
                margin: 0 0 .75rem;
                color: #8d681c;
                font-size: .8rem;
                font-weight: 800;
                letter-spacing: .12em;
                text-transform: uppercase;
            }
            .artifact-detail-description p {
                margin: 0;
                color: #514a3e;
                font-size: 1.02rem;
                line-height: 1.9;
                text-align: left;
                white-space: pre-line;
            }
            .artifact-detail-facts {
                display: grid;
                grid-template-columns: repeat(auto-fit, minmax(145px, 1fr));
                gap: 1rem 1.5rem;
                margin: 2rem 0 0;
            }
            .artifact-detail-fact {
                min-width: 0;
                padding-top: .8rem;
                border-top: 1px solid rgba(160, 112, 16, .25);
            }
            .artifact-detail-fact dt {
                margin-bottom: .35rem;
                color: #887b64;
                font-size: .72rem;
                font-weight: 700;
                letter-spacing: .08em;
                text-transform: uppercase;
            }
            .artifact-detail-fact dd {
                margin: 0;
                color: #302817;
                font-weight: 700;
                line-height: 1.55;
                overflow-wrap: anywhere;
            }
            .artifact-detail-fact dd small {
                display: block;
                margin-top: .4rem;
                color: #756b58;
                font-weight: 400;
            }
            .artifact-share-actions {
                justify-content: flex-start !important;
                margin-top: 2rem;
                padding-top: 1rem;
                border-top: 1px solid rgba(160, 112, 16, .2);
            }
            #artifact-qr-scanner-result #artifactDetailContent {
                grid-template-columns: minmax(0, .9fr) minmax(0, 1.1fr);
                gap: 1.25rem;
            }
            #artifact-qr-scanner-result .artifact-detail-visual { position: static; }
            #artifact-qr-scanner-result #artifactDetailContent .artifact-detail-image-zoom,
            #artifact-qr-scanner-result .artifact-detail-placeholder { min-height: min(38vh, 320px); }
            #artifact-qr-scanner-result #artifactDetailContent .artifact-detail-image-zoom img { max-height: 38vh; }
            @media (max-width: 767.98px) {
                #artifactDetailContent { grid-template-columns: 1fr; gap: 1.75rem; }
                #artifact-qr-scanner-result #artifactDetailContent { grid-template-columns: 1fr; gap: 1rem; }
                .artifact-detail-visual { position: static; }
                #artifactDetailContent .artifact-detail-image-zoom,
                .artifact-detail-placeholder { min-height: min(58vh, 460px); }
                #artifactDetailContent .artifact-detail-image-zoom img { max-height: 58vh; }
                .artifact-detail-copy { padding: 0; }
            }
        </style>
        <div class="artifact-detail-visual">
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
                         alt="<?= $artifactImageAlt ?>" data-machine-translate-attribute="alt">
                    <span class="artifact-image-zoom-hint" aria-hidden="true"><i class="fas fa-expand"></i></span>
                </button>
            <?php else: ?>
                <div class="artifact-detail-placeholder" aria-hidden="true">
                    <i class="fas fa-landmark"></i>
                </div>
            <?php endif; ?>
        </div>
        <article class="artifact-detail-copy">
            <?php if (!empty($a['category_name'])): ?>
                <p class="artifact-detail-category" data-machine-translate>
                    <i class="fas fa-tag me-2" aria-hidden="true"></i><?= htmlspecialchars($a['category_name'], ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>
            <section class="artifact-detail-description">
                <h1 class="artifact-detail-title" data-machine-translate><?= htmlspecialchars($a['name'], ENT_QUOTES, 'UTF-8') ?></h1>
                <div class="artifact-detail-accent" aria-hidden="true"></div>
                <h2 data-machine-translate>Mô tả chi tiết</h2>
                <p data-machine-translate><?= htmlspecialchars($a['description'] ?? 'Chưa có mô tả.', ENT_QUOTES, 'UTF-8') ?></p>
            </section>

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
            <?php if (!empty($a['origin']) || !empty($a['period']) || $status !== 'normal'): ?>
                <dl class="artifact-detail-facts">
                    <?php if (!empty($a['origin'])): ?>
                        <div class="artifact-detail-fact">
                            <dt><i class="fas fa-map-marker-alt me-1" aria-hidden="true"></i><span data-machine-translate>Nguồn gốc</span></dt>
                            <dd data-machine-translate><?= htmlspecialchars($a['origin'], ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($a['period'])): ?>
                        <div class="artifact-detail-fact">
                            <dt><i class="fas fa-history me-1" aria-hidden="true"></i><span data-machine-translate>Thời kỳ</span></dt>
                            <dd data-machine-translate><?= htmlspecialchars($a['period'], ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                    <?php endif; ?>
                    <?php if ($status !== 'normal'): ?>
                        <div class="artifact-detail-fact">
                            <dt><i class="fas fa-heart-pulse me-1" aria-hidden="true"></i><span data-machine-translate>Tình trạng</span></dt>
                            <dd>
                                <span data-machine-translate><?= htmlspecialchars($statusLabels[$status] ?? 'Cần kiểm tra', ENT_QUOTES, 'UTF-8') ?></span>
                                <?php if (!empty($a['deterioration_note'])): ?>
                                    <small data-machine-translate><?= htmlspecialchars($a['deterioration_note'], ENT_QUOTES, 'UTF-8') ?></small>
                                <?php endif; ?>
                            </dd>
                        </div>
                    <?php endif; ?>
                </dl>
            <?php endif; ?>

            <div class="d-flex align-items-center flex-wrap gap-2 artifact-share-actions"
                 data-artifact-share-actions>
                <span class="text-muted small me-1" data-machine-translate>Chia sẻ</span>
                <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($artifactShareUrl) ?>"
                   target="_blank" rel="noopener noreferrer"
                   aria-label="Chia sẻ lên Facebook" data-machine-translate-attribute="aria-label"
                   class="btn btn-sm btn-primary text-white d-inline-flex align-items-center justify-content-center"
                   style="width: 36px; height: 36px; padding: 0; border-radius: 6px;">
                    <i class="fab fa-facebook-f" aria-hidden="true"></i>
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
        </article>
    </main>
</div>

<?php if (!$isArtifactDetailFragment): ?>
    <?php include 'includes/artifact-image-zoom.php'; ?>
    <?php include 'includes/footer.php'; ?>
<?php endif; ?>