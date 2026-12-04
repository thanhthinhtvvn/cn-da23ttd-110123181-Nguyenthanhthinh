<?php
require_once 'config/db.php';
$page_title = 'Hiện Vật - Bảo Tàng Văn Hóa Dân Tộc Khmer';
include 'includes/header.php';

// Không giả định bảng danh mục tồn tại: danh sách hiện vật vẫn hoạt động
// khi database chỉ có các cột cơ bản của bảng artifacts.
$categories = null;
$hasCategoriesTable = $conn->query("SHOW TABLES LIKE 'categories'");
if ($hasCategoriesTable && $hasCategoriesTable->num_rows > 0
    && museum_has_column($conn, 'artifacts', 'category_id')) {
    $categories = $conn->query("SELECT * FROM categories ORDER BY name");
}

// Lọc theo danh mục
$filter_cat = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search = isset($_GET['search']) ? $conn->real_escape_string(trim($_GET['search'])) : '';
$sortValue = $_GET['sort'] ?? 'newest';
$sort = is_string($sortValue) && in_array($sortValue, ['az', 'za'], true)
    ? $sortValue
    : 'newest';
$orderBy = 'a.created_at DESC, a.id DESC';
if ($sort === 'az') {
    $orderBy = 'a.name ASC, a.id ASC';
} elseif ($sort === 'za') {
    $orderBy = 'a.name DESC, a.id DESC';
}

$where = "WHERE 1=1";
if ($filter_cat > 0 && $categories !== null
    && museum_has_column($conn, 'artifacts', 'category_id')) {
    $where .= " AND a.category_id = $filter_cat";
}
if ($search !== '') {
    $searchConditions = "a.name LIKE '%$search%'";
    if (museum_has_column($conn, 'artifacts', 'origin')) {
        $searchConditions .= " OR a.origin LIKE '%$search%'";
    }
    $where .= " AND (" . $searchConditions . ")";
}

if ($categories !== null) {
    $artifacts = $conn->query("SELECT a.*, c.name as category_name
                               FROM artifacts a
                               LEFT JOIN categories c ON a.category_id = c.id
                               $where ORDER BY $orderBy");
} else {
    $artifacts = $conn->query("SELECT a.*, NULL AS category_name
                               FROM artifacts a
                               $where ORDER BY $orderBy");
}
?>



<div class="container my-5">

    <!-- Tìm kiếm & lọc -->
    <form method="GET" class="row g-2 mb-4">
        <div class="col-md-5">
            <div class="input-group">
                <span class="input-group-text bg-warning text-white border-0"><i class="fas fa-search"></i></span>
                <input type="text" name="search" class="form-control border-warning" placeholder="Tìm theo tên, nguồn gốc..." value="<?= htmlspecialchars($search) ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="category" class="form-select border-warning">
                <option value="0">-- Tất cả danh mục --</option>
                <?php if ($categories !== null): ?>
                <?php $categories->data_seek(0); while ($cat = $categories->fetch_assoc()): ?>
                <option value="<?= $cat['id'] ?>" data-machine-translate <?= $filter_cat == $cat['id'] ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat['name']) ?>
                </option>
                <?php endwhile; ?>
                <?php endif; ?>
            </select>
        </div>
        <div class="col-md-2">
            <label class="visually-hidden" for="artifactSort">Sắp xếp hiện vật</label>
            <select id="artifactSort" name="sort" class="form-select border-warning" aria-label="Sắp xếp hiện vật">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                <option value="az" <?= $sort === 'az' ? 'selected' : '' ?>>A đến Z</option>
                <option value="za" <?= $sort === 'za' ? 'selected' : '' ?>>Z đến A</option>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-warning text-white w-100">
                <i class="fas fa-filter me-1"></i>Lọc
            </button>
        </div>
    </form>

    <!-- Số kết quả -->
    <p class="text-muted mb-3">
        <i class="fas fa-cubes me-1 text-warning"></i>
        <strong><?= $artifacts->num_rows ?></strong> <span data-machine-translate>hiện vật</span>
    </p>

    <!-- Danh sách hiện vật -->
    <div class="row">
        <?php if ($artifacts->num_rows > 0): ?>
            <?php while ($a = $artifacts->fetch_assoc()): ?>
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="card h-100 border-0 shadow-sm card-hover artifact-card-hover" style="border-top: 3px solid #C8961E !important;">
                    <!-- Ảnh -->
                    <?php if (!empty($a['image']) && file_exists("uploads/artifacts/" . $a['image'])): ?>
                        <a href="artifact_detail.php?id=<?= (int) $a['id'] ?>"
                           class="artifact-card-image-link"
                           data-artifact-detail-modal
                           aria-label="Xem chi tiết: <?= htmlspecialchars($a['name'], ENT_QUOTES, 'UTF-8') ?>"
                           data-machine-translate-attribute="aria-label">
                            <img src="uploads/artifacts/<?= htmlspecialchars($a['image'], ENT_QUOTES, 'UTF-8') ?>"
                                 alt="<?= htmlspecialchars($a['name'], ENT_QUOTES, 'UTF-8') ?>"
                                 data-machine-translate-attribute="alt">
                        </a>
                    <?php else: ?>
                        <a href="artifact_detail.php?id=<?= (int) $a['id'] ?>"
                           class="artifact-card-image-link artifact-card-image-placeholder"
                           data-artifact-detail-modal
                           aria-label="Xem chi tiết: <?= htmlspecialchars($a['name'], ENT_QUOTES, 'UTF-8') ?>"
                           data-machine-translate-attribute="aria-label">
                            <i class="fas fa-landmark fa-4x" style="color:#C8961E;opacity:0.5"></i>
                        </a>
                    <?php endif; ?>

                    <div class="card-body">
                        <!-- Badge danh mục -->
                        <?php if (!empty($a['category_name'])): ?>
                        <span class="badge mb-2" data-machine-translate style="background:#C8961E">
                            <?= htmlspecialchars($a['category_name']) ?>
                        </span>
                        <?php endif; ?>

                        <h5 class="card-title fw-bold" data-machine-translate><?= htmlspecialchars($a['name']) ?></h5>
                        <!-- Thông tin nhanh -->
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <?php if (!empty($a['origin'])): ?>
                            <small class="text-muted">
                                <i class="fas fa-map-marker-alt text-warning me-1"></i><span data-machine-translate><?= htmlspecialchars($a['origin']) ?></span>
                            </small>
                            <?php endif; ?>
                            <?php if (!empty($a['period'])): ?>
                            <small class="text-muted">
                                <i class="fas fa-clock text-warning me-1"></i><span data-machine-translate><?= htmlspecialchars($a['period']) ?></span>
                            </small>
                            <?php endif; ?>
                        </div>

                        <a href="artifact_detail.php?id=<?= $a['id'] ?>"
                           class="btn btn-sm btn-warning text-white w-100"
                           data-artifact-detail-modal>
                            <i class="fas fa-eye me-1"></i>Xem chi tiết
                        </a>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        <?php else: ?>
        <div class="col-12 text-center py-5">
            <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
            <p class="text-muted" data-machine-translate>Không tìm thấy hiện vật nào.</p>
            <a href="artifacts.php" class="btn btn-warning text-white">Xem tất cả</a>
        </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .artifact-card-image-link {
        display: flex;
        height: clamp(240px, 30vw, 320px);
        align-items: center;
        justify-content: center;
        overflow: hidden;
        padding: .75rem;
        background: #fdf6e3;
    }
    .artifact-card-image-link img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: contain;
        object-position: center;
        transition: transform .3s ease, filter .3s ease;
    }
    .artifact-card-image-link:hover img,
    .artifact-card-image-link:focus-visible img {
        transform: scale(1.035);
        filter: brightness(1.06);
    }
    .artifact-card-image-placeholder {
        background: linear-gradient(135deg, #f0e0a0, #e8c96a);
        text-decoration: none;
    }
</style>

<?php include 'includes/artifact-detail-modal.php'; ?>
<?php include 'includes/footer.php'; ?>
