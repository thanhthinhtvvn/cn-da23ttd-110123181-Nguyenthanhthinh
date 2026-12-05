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
$letterValue = $_GET['letter'] ?? '';
$letter = is_string($letterValue) && preg_match('/^[a-z]$/i', $letterValue)
    ? strtoupper($letterValue)
    : '';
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
$artifactItems = [];
while ($artifact = $artifacts->fetch_assoc()) {
    $artifactItems[] = $artifact;
}
?>



<div class="container my-5">
    <section class="artifact-search-panel">
        <div class="artifact-search-heading">
            <p data-machine-translate>Bộ sưu tập bảo tàng</p>
            <h1 data-machine-translate>Bạn đang tìm hiện vật nào?</h1>
        </div>
        <form method="GET" class="artifact-search-form" role="search">
            <input type="hidden" name="category" value="<?= $filter_cat ?>">
            <input type="hidden" name="sort" value="<?= htmlspecialchars($sort, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="letter" value="<?= htmlspecialchars($letter, ENT_QUOTES, 'UTF-8') ?>">
            <div class="artifact-search-main">
                <div class="artifact-search-control position-relative">
                    <div class="input-group">
                        <input type="search" id="artifactSearchInput" name="search" class="form-control border-warning"
                               placeholder="Tìm theo tên, nguồn gốc..." value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                               data-machine-translate-attribute="placeholder"
                               autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false"
                               aria-controls="artifactSearchSuggestions">
                        <button class="btn artifact-search-submit" type="submit" aria-label="Tìm kiếm" data-machine-translate-attribute="aria-label">
                            <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div id="artifactSearchSuggestions" class="artifact-search-suggestions" role="listbox" aria-live="polite" hidden></div>
                </div>
            </div>
        </form>
        <form id="artifactLetterForm" method="get" class="artifact-letter-form">
            <input type="hidden" name="category" value="<?= $filter_cat ?>">
            <input type="hidden" name="sort" value="<?= htmlspecialchars($sort, ENT_QUOTES, 'UTF-8') ?>">
            <?php if ($search !== ''): ?>
                <input type="hidden" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>
            <input id="artifactLetterValue" type="hidden" name="letter"
                   value="<?= htmlspecialchars($letter, ENT_QUOTES, 'UTF-8') ?>">
            <div id="artifactLetterDial" class="artifact-letter-dial">
                <button id="artifactLetterUp" type="button" class="artifact-letter-arrow"
                        aria-label="Xoay lên chữ tiếp theo">
                    <i class="fas fa-chevron-up" aria-hidden="true"></i>
                </button>
                <div id="artifactLetterSlider" class="artifact-letter-slider" role="slider" tabindex="0"
                     aria-label="Kéo để xoay chữ cái"
                     aria-orientation="vertical"
                     aria-valuemin="0" aria-valuemax="25"
                     aria-valuenow="<?= $letter === '' ? '0' : (ord($letter) - ord('A')) ?>"
                     aria-valuetext="<?= htmlspecialchars($letter !== '' ? $letter : 'Tất cả', ENT_QUOTES, 'UTF-8') ?>">
                    <span class="artifact-letter-thumb" aria-hidden="true">
                        <?= htmlspecialchars($letter, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>
                <button id="artifactLetterDown" type="button" class="artifact-letter-arrow"
                        aria-label="Xoay xuống chữ trước đó">
                    <i class="fas fa-chevron-down" aria-hidden="true"></i>
                </button>
            </div>
        </form>
    </section>

    <div class="artifact-results-toolbar">
        <p class="text-muted artifact-results-count">
            <i class="fas fa-cubes me-1 text-warning"></i>
            <strong><?= count($artifactItems) ?></strong> <span data-machine-translate>hiện vật</span>
        </p>
        <form id="artifactFilterForm" method="get" class="artifact-filter-form">
            <?php if ($search !== ''): ?>
                <input type="hidden" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>
            <input type="hidden" name="letter" value="<?= htmlspecialchars($letter, ENT_QUOTES, 'UTF-8') ?>">
            <div class="artifact-filter-picker">
                <input id="artifactCategoryFilter" type="hidden" name="category" value="<?= $filter_cat ?>">
                <button id="artifactCategoryButton" type="button" class="artifact-filter-button"
                        aria-label="Hiển thị tất cả danh mục"
                        data-machine-translate-attribute="aria-label">
                    <span data-machine-translate>Tất cả danh mục</span>
                </button>
            </div>
            <div class="artifact-filter-picker">
                <label id="artifactSortLabel" class="visually-hidden" for="artifactSortFilter" data-machine-translate>Sắp xếp hiện vật</label>
                <select id="artifactSortFilter" name="sort" class="form-select"
                        aria-label="Sắp xếp hiện vật" data-machine-translate-attribute="aria-label">
                    <option value="newest" data-machine-translate <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                    <option value="az" data-machine-translate <?= $sort === 'az' ? 'selected' : '' ?>>A đến Z</option>
                    <option value="za" data-machine-translate <?= $sort === 'za' ? 'selected' : '' ?>>Z đến A</option>
                </select>
                <button id="artifactSortButton" type="button" class="artifact-filter-button"
                        aria-labelledby="artifactSortLabel artifactSortButtonLabel"
                        aria-haspopup="listbox" aria-expanded="false" aria-controls="artifactSortMenu" hidden>
                    <span id="artifactSortButtonLabel" data-machine-translate>Mới nhất</span>
                    <i class="fas fa-chevron-down" aria-hidden="true"></i>
                </button>
                <div id="artifactSortMenu" class="artifact-filter-menu" role="listbox" hidden></div>
            </div>
            <noscript><button type="submit" class="btn btn-outline-warning" data-machine-translate>Áp dụng</button></noscript>
        </form>
    </div>

    <div class="artifact-browser-results">
            <div id="artifactPageGallery" class="artifact-page-gallery"
                 <?= count($artifactItems) === 0 ? 'hidden' : '' ?>>
                <?php foreach (array_chunk($artifactItems, 3) as $artifactGroup): ?>
                    <?php
                    $groupClass = count($artifactGroup) === 1
                        ? 'has-one'
                        : (count($artifactGroup) === 2 ? 'has-two' : '');
                    ?>
                    <div class="artifact-page-mosaic <?= $groupClass ?>">
                        <?php foreach ($artifactGroup as $a): ?>
                            <?php
                            $artifactName = (string) ($a['name'] ?? '');
                            $artifactInitial = '';
                            $trimmedArtifactName = trim($artifactName);
                            if (preg_match('/^./us', $trimmedArtifactName, $initialMatch)) {
                                $artifactInitial = $initialMatch[0];
                                if (function_exists('iconv')) {
                                    $transliteratedInitial = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $artifactInitial);
                                    if ($transliteratedInitial !== false && $transliteratedInitial !== '') {
                                        $artifactInitial = $transliteratedInitial;
                                    }
                                }
                                $artifactInitial = strtoupper(substr($artifactInitial, 0, 1));
                            }
                            $artifactImage = !empty($a['image'])
                                && is_file(__DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'artifacts' . DIRECTORY_SEPARATOR . basename($a['image']));
                            ?>
                            <a href="artifact_detail.php?id=<?= (int) $a['id'] ?>"
                               class="artifact-page-tile"
                               data-artifact-detail-modal
                               data-artifact-initial="<?= htmlspecialchars($artifactInitial, ENT_QUOTES, 'UTF-8') ?>"
                               aria-label="Xem chi tiết: <?= htmlspecialchars($artifactName, ENT_QUOTES, 'UTF-8') ?>"
                               data-machine-translate-attribute="aria-label">
                                <?php if ($artifactImage): ?>
                                    <img src="uploads/artifacts/<?= htmlspecialchars(basename($a['image']), ENT_QUOTES, 'UTF-8') ?>"
                                         alt="<?= htmlspecialchars($artifactName, ENT_QUOTES, 'UTF-8') ?>"
                                         loading="lazy"
                                         data-machine-translate-attribute="alt">
                                <?php else: ?>
                                    <span class="artifact-page-placeholder" aria-hidden="true">
                                        <i class="fas fa-landmark"></i>
                                    </span>
                                <?php endif; ?>
                                <?php if (!empty($a['category_name'])): ?>
                                    <span class="artifact-page-category" data-machine-translate>
                                        <?= htmlspecialchars($a['category_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                <?php endif; ?>
                                <span class="artifact-page-caption">
                                    <strong data-machine-translate><?= htmlspecialchars($artifactName, ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="artifact-page-meta">
                                        <?php if (!empty($a['origin'])): ?>
                                            <span><i class="fas fa-map-marker-alt" aria-hidden="true"></i><span data-machine-translate>Nguồn gốc</span><span data-machine-translate><?= htmlspecialchars($a['origin'], ENT_QUOTES, 'UTF-8') ?></span></span>
                                        <?php endif; ?>
                                        <?php if (!empty($a['period'])): ?>
                                            <span><i class="fas fa-clock" aria-hidden="true"></i><span data-machine-translate>Thời kỳ</span><span data-machine-translate><?= htmlspecialchars($a['period'], ENT_QUOTES, 'UTF-8') ?></span></span>
                                        <?php endif; ?>
                                    </span>
                                    <span class="artifact-page-detail-label">
                                        <span data-machine-translate>Xem chi tiết</span>
                                        <i class="fas fa-arrow-right" aria-hidden="true"></i>
                                    </span>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <div id="artifactNoResults" class="text-center py-5" <?= count($artifactItems) > 0 ? 'hidden' : '' ?>>
                <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
                <p class="text-muted" data-machine-translate>Không tìm thấy hiện vật nào.</p>
        </div>
    </div>
</div>

<style>
    .artifact-search-panel {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1.2fr) 6.25rem;
        align-items: center;
        gap: clamp(1.25rem, 3vw, 2.5rem);
        padding: clamp(1.25rem, 3vw, 2rem) 0 1.6rem;
        background: transparent;
    }
    .artifact-search-heading p {
        margin-bottom: .6rem;
        color: #a07010;
        font-size: .78rem;
        font-weight: 800;
        letter-spacing: .14em;
        text-transform: uppercase;
    }
    .artifact-search-heading h1 {
        margin: 0;
        color: #111;
        font-size: clamp(2.2rem, 4.2vw, 3.8rem);
        font-weight: 900;
        letter-spacing: -.055em;
        line-height: 1.02;
    }
    .artifact-search-form { display: flex; min-width: 0; flex-direction: column; gap: .75rem; }
    .artifact-results-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .75rem 1rem;
        margin-bottom: 1rem;
    }
    .artifact-results-count { margin: 0; white-space: nowrap; }
    .artifact-filter-form {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: .6rem;
        margin: 0;
    }
    .artifact-filter-form .form-select {
        min-width: 170px;
        border-color: rgba(160, 112, 16, .32);
        border-radius: 999px;
        color: #302817;
        font-weight: 600;
    }
    .artifact-filter-picker { position: relative; }
    .artifact-filter-button[hidden] { display: none; }
    .artifact-filter-button {
        display: flex;
        width: 100%;
        min-width: 170px;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
        padding: .55rem 1rem;
        border: 1px solid rgba(160, 112, 16, .32);
        border-radius: 999px;
        background: #fff;
        color: #302817;
        font: inherit;
        font-weight: 600;
        text-align: left;
        cursor: pointer;
    }
    .artifact-filter-button:focus-visible {
        outline: 3px solid rgba(160, 112, 16, .3);
        outline-offset: 2px;
    }
    .artifact-filter-button i { color: #a07010; font-size: .75rem; }
    .artifact-filter-menu {
        position: absolute;
        z-index: 20;
        top: calc(100% + .4rem);
        right: 0;
        left: 0;
        max-height: 16rem;
        overflow-y: auto;
        padding: .35rem;
        border: 1px solid rgba(160, 112, 16, .2);
        border-radius: .85rem;
        background: #fff;
        box-shadow: 0 .75rem 2rem rgba(35, 29, 17, .14);
    }
    .artifact-filter-menu[hidden] { display: none; }
    .artifact-filter-option {
        display: block;
        width: 100%;
        padding: .55rem .75rem;
        border: 0;
        border-radius: .55rem;
        background: transparent;
        color: #302817;
        font: inherit;
        text-align: left;
        cursor: pointer;
    }
    .artifact-filter-option:hover,
    .artifact-filter-option[aria-selected="true"] {
        background: rgba(160, 112, 16, .1);
        color: #684500;
    }
    .artifact-letter-form {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-self: center;
        margin: 0;
    }
    .artifact-letter-dial {
        display: flex;
        width: 6rem;
        flex-direction: column;
        align-items: center;
        gap: .25rem;
    }
    .artifact-letter-arrow {
        display: grid;
        width: 2rem;
        height: 1.5rem;
        place-items: center;
        border: 0;
        border-radius: 999px;
        background: transparent;
        color: #a07010;
        cursor: pointer;
        transition: color .15s ease, transform .15s ease;
    }
    .artifact-letter-arrow:hover,
    .artifact-letter-arrow:focus-visible {
        outline: 0;
        color: #684500;
        transform: scale(1.15);
    }
    .artifact-letter-arrow:active { transform: scale(.9); }
    .artifact-letter-slider {
        position: relative;
        display: grid;
        width: 6rem;
        height: 8rem;
        place-items: center;
        --letter-step: 120px;
        cursor: ns-resize;
        touch-action: none;
        user-select: none;
    }
    .artifact-letter-slider:focus-visible {
        outline: 3px solid rgba(160, 112, 16, .42);
        outline-offset: 4px;
    }
    .artifact-letter-thumb {
        display: grid;
        width: auto;
        height: auto;
        place-items: center;
        color: #a07010;
        font-size: 5rem;
        font-weight: 900;
        line-height: 1;
        pointer-events: none;
        transform: perspective(12rem) rotateX(0);
    }
    .artifact-letter-dial.rolling-up .artifact-letter-thumb {
        animation: artifact-letter-roll-up .8s ease-out;
    }
    .artifact-letter-dial.rolling-down .artifact-letter-thumb {
        animation: artifact-letter-roll-down .8s ease-out;
    }
    @keyframes artifact-letter-roll-up {
        from { transform: perspective(12rem) rotateX(-35deg) translateY(.35rem); opacity: .35; }
        to { transform: perspective(12rem) rotateX(0) translateY(0); opacity: 1; }
    }
    @keyframes artifact-letter-roll-down {
        from { transform: perspective(12rem) rotateX(35deg) translateY(-.35rem); opacity: .35; }
        to { transform: perspective(12rem) rotateX(0) translateY(0); opacity: 1; }
    }
    .artifact-browser-results { min-width: 0; }
    .artifact-page-gallery[hidden],
    #artifactNoResults[hidden] { display: none !important; }
    .artifact-search-main {
        display: flex;
        align-items: center;
    }
    .artifact-search-control {
        min-width: 0;
        flex: 1 1 100%;
    }
    .artifact-search-control .input-group {
        min-height: 68px;
        border-bottom: 1px solid rgba(48,40,23,.48);
    }
    .artifact-search-control .form-control {
        border: 0 !important;
        background: transparent;
        box-shadow: none !important;
        font-size: clamp(1.05rem, 1.8vw, 1.35rem);
    }
    .artifact-search-submit {
        display: grid;
        width: 60px;
        flex: 0 0 60px;
        place-items: center;
        border: 0;
        background: transparent;
        color: #302817;
        font-size: 1.7rem;
    }
    .artifact-search-submit:hover { color: #a07010; }
    .artifact-search-suggestions {
        position: absolute;
        z-index: 20;
        top: calc(100% + .3rem);
        right: 0;
        left: 0;
        max-height: 300px;
        overflow-y: auto;
        padding: .3rem;
        border: 1px solid rgba(200, 150, 30, .45);
        border-radius: .65rem;
        background: #fff;
        box-shadow: 0 .75rem 1.75rem rgba(40, 30, 12, .18);
    }
    .artifact-search-suggestions[hidden] {
        display: none;
    }
    .artifact-search-suggestion {
        display: flex;
        width: 100%;
        flex-direction: column;
        align-items: flex-start;
        gap: .12rem;
        padding: .6rem .75rem;
        border: 0;
        border-radius: .4rem;
        background: transparent;
        color: #302817;
        text-align: left;
    }
    .artifact-search-suggestion:hover,
    .artifact-search-suggestion:focus-visible,
    .artifact-search-suggestion[aria-selected="true"] {
        outline: 0;
        background: #fff5d8;
    }
    .artifact-search-suggestion small {
        color: #756b58;
    }
    .artifact-page-gallery {
        display: grid;
        gap: 1.25rem;
    }
    .artifact-page-mosaic {
        display: grid;
        min-height: 460px;
        grid-template-columns: minmax(0, 1.18fr) minmax(0, .82fr);
        grid-template-rows: repeat(2, minmax(0, 1fr));
        gap: .85rem;
    }
    .artifact-page-tile {
        position: relative;
        display: block;
        min-height: 0;
        overflow: hidden;
        border-radius: 1rem;
        background: #e8dfcd;
        box-shadow: 0 1rem 2.2rem rgba(67, 45, 8, .14);
        color: #fff;
        text-decoration: none;
    }
    .artifact-page-tile:first-child {
        grid-column: 1;
        grid-row: 1 / span 2;
    }
    .artifact-page-tile:nth-child(2) {
        grid-column: 2;
        grid-row: 1;
    }
    .artifact-page-tile:nth-child(3) {
        grid-column: 2;
        grid-row: 2;
    }
    .artifact-page-mosaic.has-one .artifact-page-tile:first-child {
        grid-column: 1 / -1;
    }
    .artifact-page-mosaic.has-two .artifact-page-tile:nth-child(2) {
        grid-row: 1 / span 2;
    }
    .artifact-page-tile img,
    .artifact-page-placeholder {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center;
        transition: transform .45s ease, filter .35s ease;
    }
    .artifact-page-placeholder {
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #d9c58f, #a9822a);
        color: rgba(255, 255, 255, .78);
        font-size: 3rem;
    }
    .artifact-page-tile::after {
        position: absolute;
        inset: 30% 0 0;
        background: linear-gradient(180deg, transparent, rgba(20, 17, 12, .82));
        content: "";
        pointer-events: none;
    }
    .artifact-page-tile:hover img,
    .artifact-page-tile:focus-visible img {
        filter: saturate(1.08);
        transform: scale(1.045);
    }
    .artifact-page-tile:focus-visible {
        outline: 3px solid #a07010;
        outline-offset: 3px;
    }
    .artifact-page-category {
        position: absolute;
        z-index: 2;
        top: .9rem;
        left: .9rem;
        max-width: calc(100% - 1.8rem);
        padding: .4rem .7rem;
        overflow: hidden;
        border-radius: 999px;
        background: rgba(160, 112, 16, .94);
        color: #fff;
        font-size: .78rem;
        font-weight: 700;
        text-overflow: ellipsis;
        white-space: nowrap;
    }
    .artifact-page-caption {
        position: absolute;
        z-index: 1;
        right: 1rem;
        bottom: 1rem;
        left: 1rem;
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: .6rem 1rem;
        flex-wrap: wrap;
    }
    .artifact-page-caption strong {
        flex: 1 1 60%;
        font-size: clamp(1rem, 1.7vw, 1.35rem);
        line-height: 1.3;
        text-transform: uppercase;
    }
    .artifact-page-meta {
        display: flex;
        flex: 1 1 100%;
        flex-wrap: wrap;
        gap: .35rem 1rem;
        color: rgba(255, 255, 255, .88);
        font-size: .83rem;
    }
    .artifact-page-meta > span {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
    }
    .artifact-page-detail-label {
        display: inline-flex;
        flex: 0 0 auto;
        align-items: center;
        gap: .4rem;
        font-size: .88rem;
        font-weight: 800;
        white-space: nowrap;
    }
    @media (max-width: 575.98px) {
        .artifact-search-panel {
            grid-template-columns: minmax(0, 1fr) 4.75rem;
            gap: 1.1rem;
            padding: 1rem 0 1.25rem;
        }
        .artifact-search-heading { grid-column: 1 / -1; }
        .artifact-search-form { grid-column: 1; }
        .artifact-letter-form { grid-column: 2; }
        .artifact-search-heading h1 { font-size: clamp(2rem, 10vw, 2.8rem); }
        .artifact-results-toolbar {
            align-items: stretch;
            flex-direction: column;
        }
        .artifact-filter-form { justify-content: stretch; }
        .artifact-filter-form > div { min-width: 0; flex: 1 1 0; }
        .artifact-filter-form .form-select { width: 100%; min-width: 0; }
        .artifact-filter-button { min-width: 0; }
        .artifact-letter-dial { width: 4.75rem; }
        .artifact-letter-slider {
            width: 4.75rem;
            height: 7rem;
            --letter-step: 112px;
        }
        .artifact-letter-thumb {
            font-size: 4rem;
        }
        .artifact-page-mosaic {
            min-height: 380px;
            gap: .55rem;
        }
        .artifact-page-tile {
            border-radius: .75rem;
        }
        .artifact-page-caption {
            right: .65rem;
            bottom: .65rem;
            left: .65rem;
            gap: .35rem;
        }
        .artifact-page-caption strong {
            flex-basis: 100%;
            font-size: .9rem;
        }
        .artifact-page-meta {
            font-size: .7rem;
        }
        .artifact-page-detail-label {
            font-size: .75rem;
        }
        .artifact-page-category {
            top: .55rem;
            left: .55rem;
            font-size: .68rem;
        }
    }
    @media (prefers-reduced-motion: reduce) {
        .artifact-page-tile img,
        .artifact-letter-dial .artifact-letter-thumb {
            transition: none;
            animation: none !important;
        }
    }
</style>

<script>
(() => {
    const letterSlider = document.getElementById('artifactLetterSlider');
    const letterForm = document.getElementById('artifactLetterForm');
    const letterValue = document.getElementById('artifactLetterValue');
    const letterDial = document.getElementById('artifactLetterDial');
    const letterUp = document.getElementById('artifactLetterUp');
    const letterDown = document.getElementById('artifactLetterDown');
    const artifactGallery = document.getElementById('artifactPageGallery');
    const artifactNoResults = document.getElementById('artifactNoResults');
    const artifactCount = document.querySelector('.artifact-results-count strong');
    if (letterSlider && letterForm && letterValue && artifactGallery && artifactNoResults && artifactCount) {
        const thumb = letterSlider.querySelector('.artifact-letter-thumb');
        const artifactTiles = Array.from(artifactGallery.querySelectorAll('.artifact-page-tile'));
        const dragStepSize = parseFloat(getComputedStyle(letterSlider).getPropertyValue('--letter-step')) || 120;
        let currentIndex = letterValue.value
            ? letterValue.value.charCodeAt(0) - 65
            : -1;
        let dragStartIndex = currentIndex;
        let dragStartY = 0;
        let lastDragStep = 0;
        let pointerMoved = false;
        let lastLetterChangeAt = 0;

        const syncLetterFields = () => {
            document.querySelectorAll('input[name="letter"]').forEach(field => {
                if (field !== letterValue) field.value = letterValue.value;
            });
        };
        const updateLetterUrl = () => {
            const url = new URL(window.location.href);
            if (letterValue.value) {
                url.searchParams.set('letter', letterValue.value);
            } else {
                url.searchParams.delete('letter');
            }
            window.history.replaceState(window.history.state, '', url.href);
        };
        const renderArtifactFilter = () => {
            const matches = artifactTiles.filter(tile =>
                letterValue.value === '' || tile.dataset.artifactInitial === letterValue.value
            );
            artifactGallery.replaceChildren();
            for (let index = 0; index < matches.length; index += 3) {
                const group = matches.slice(index, index + 3);
                const mosaic = document.createElement('div');
                mosaic.className = 'artifact-page-mosaic';
                if (group.length === 1) mosaic.classList.add('has-one');
                if (group.length === 2) mosaic.classList.add('has-two');
                group.forEach(tile => mosaic.appendChild(tile));
                artifactGallery.appendChild(mosaic);
            }
            artifactGallery.hidden = matches.length === 0;
            artifactNoResults.hidden = matches.length > 0;
            artifactCount.textContent = String(matches.length);
            updateLetterUrl();
        };
        const setLetter = (index, direction) => {
            const now = Date.now();
            if (now - lastLetterChangeAt < 750) return false;
            lastLetterChangeAt = now;
            currentIndex = ((index % 26) + 26) % 26;
            const letter = String.fromCharCode(65 + currentIndex);
            letterValue.value = letter;
            syncLetterFields();
            letterSlider.setAttribute('aria-valuenow', String(currentIndex));
            letterSlider.setAttribute('aria-valuetext', letter);
            if (thumb) thumb.textContent = letter;
            if (letterDial && direction) {
                letterDial.classList.remove('rolling-up', 'rolling-down');
                void letterDial.offsetWidth;
                letterDial.classList.add(direction > 0 ? 'rolling-up' : 'rolling-down');
            }
            renderArtifactFilter();
            return true;
        };
        const clearLetter = () => {
            currentIndex = -1;
            letterValue.value = '';
            syncLetterFields();
            letterSlider.setAttribute('aria-valuenow', '0');
            letterSlider.setAttribute('aria-valuetext', 'Tất cả');
            if (thumb) thumb.textContent = '';
            if (letterDial) letterDial.classList.remove('rolling-up', 'rolling-down');
            renderArtifactFilter();
        };
        const rotateLetter = (direction) => {
            setLetter((currentIndex < 0 ? -direction : currentIndex) + direction, direction);
        };

        renderArtifactFilter();
        letterSlider.addEventListener('pointerdown', (event) => {
            event.preventDefault();
            dragStartIndex = currentIndex;
            dragStartY = event.clientY;
            lastDragStep = 0;
            pointerMoved = false;
            letterSlider.setPointerCapture(event.pointerId);
        });
        letterSlider.addEventListener('pointermove', (event) => {
            if (letterSlider.hasPointerCapture(event.pointerId)) {
                const delta = dragStartY - event.clientY;
                if (Math.abs(delta) >= 8) pointerMoved = true;
                const step = Math.max(-1, Math.min(1, Math.trunc(delta / dragStepSize)));
                if (step === lastDragStep) return;
                let changed;
                if (dragStartIndex < 0 && step === 0) {
                    clearLetter();
                    changed = true;
                } else {
                    const nextIndex = dragStartIndex < 0
                        ? (step > 0 ? step - 1 : step + 1)
                        : dragStartIndex + step;
                    changed = setLetter(nextIndex, step - lastDragStep);
                }
                if (changed) lastDragStep = step;
            }
        });
        letterSlider.addEventListener('pointerup', (event) => {
            if (!letterSlider.hasPointerCapture(event.pointerId)) return;
            letterSlider.releasePointerCapture(event.pointerId);
            if (!pointerMoved) {
                if (letterValue.value) clearLetter();
                else rotateLetter(1);
            }
        });
        letterSlider.addEventListener('wheel', (event) => {
            event.preventDefault();
            rotateLetter(event.deltaY < 0 ? 1 : -1);
        }, { passive: false });
        letterSlider.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown' || event.key === 'ArrowRight') {
                event.preventDefault();
                rotateLetter(-1);
            } else if (event.key === 'ArrowUp' || event.key === 'ArrowLeft') {
                event.preventDefault();
                rotateLetter(1);
            } else if (event.key === 'Home') {
                event.preventDefault();
                setLetter(0, -1);
            } else if (event.key === 'End') {
                event.preventDefault();
                setLetter(25, 1);
            } else if (event.key === 'Escape') {
                event.preventDefault();
                clearLetter();
            }
        });
        if (letterUp) letterUp.addEventListener('click', () => rotateLetter(1));
        if (letterDown) letterDown.addEventListener('click', () => rotateLetter(-1));
    }

    const filterForm = document.getElementById('artifactFilterForm');
    if (filterForm) {
        filterForm.querySelectorAll('select').forEach((select) => {
            select.addEventListener('change', () => {
                if (typeof filterForm.requestSubmit === 'function') {
                    filterForm.requestSubmit();
                } else {
                    filterForm.submit();
                }
            });
        });

        const enhanceFilterButton = (selectId, buttonId, labelId, menuId) => {
            const select = document.getElementById(selectId);
            const button = document.getElementById(buttonId);
            const buttonLabel = document.getElementById(labelId);
            const menu = document.getElementById(menuId);
            const picker = button ? button.closest('.artifact-filter-picker') : null;
            if (!select || !button || !buttonLabel || !menu || !picker) return;

            const closeMenu = (restoreFocus) => {
                menu.hidden = true;
                button.setAttribute('aria-expanded', 'false');
                if (restoreFocus) button.focus();
            };
            menu.setAttribute('aria-labelledby', button.getAttribute('aria-labelledby'));
            const updateButton = () => {
                const selectedOption = select.options[select.selectedIndex];
                buttonLabel.textContent = selectedOption ? selectedOption.textContent.trim() : '';
                menu.querySelectorAll('.artifact-filter-option').forEach((optionButton) => {
                    optionButton.setAttribute(
                        'aria-selected',
                        String(optionButton.dataset.value === select.value)
                    );
                });
            };

            Array.from(select.options).forEach((option) => {
                const optionButton = document.createElement('button');
                optionButton.type = 'button';
                optionButton.className = 'artifact-filter-option';
                optionButton.setAttribute('role', 'option');
                optionButton.setAttribute('data-machine-translate', '');
                optionButton.dataset.value = option.value;
                optionButton.textContent = option.textContent.trim();
                menu.appendChild(optionButton);
            });
            select.classList.add('visually-hidden');
            select.setAttribute('aria-hidden', 'true');
            select.tabIndex = -1;
            button.hidden = false;
            updateButton();

            button.addEventListener('click', () => {
                const isOpen = button.getAttribute('aria-expanded') === 'true';
                menu.hidden = isOpen;
                button.setAttribute('aria-expanded', String(!isOpen));
                if (!isOpen) {
                    const selectedOption = menu.querySelector('[aria-selected="true"]');
                    if (selectedOption) selectedOption.focus();
                }
            });
            menu.addEventListener('click', (event) => {
                const optionButton = event.target.closest('.artifact-filter-option');
                if (!optionButton) return;
                select.value = optionButton.dataset.value;
                updateButton();
                closeMenu(false);
                select.dispatchEvent(new Event('change', { bubbles: true }));
            });
            menu.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    event.preventDefault();
                    closeMenu(true);
                } else if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    const options = Array.from(menu.querySelectorAll('.artifact-filter-option'));
                    const activeIndex = options.indexOf(document.activeElement);
                    const offset = event.key === 'ArrowDown' ? 1 : -1;
                    options[(activeIndex + offset + options.length) % options.length].focus();
                }
            });
            document.addEventListener('click', (event) => {
                if (!picker.contains(event.target) &&
                    button.getAttribute('aria-expanded') === 'true') {
                    closeMenu(false);
                }
            });
        };
        const categoryFilter = document.getElementById('artifactCategoryFilter');
        const allCategoriesButton = document.getElementById('artifactCategoryButton');
        if (categoryFilter && allCategoriesButton) {
            allCategoriesButton.addEventListener('click', () => {
                categoryFilter.value = '0';
                if (typeof filterForm.requestSubmit === 'function') {
                    filterForm.requestSubmit();
                } else {
                    filterForm.submit();
                }
            });
        }
        enhanceFilterButton(
            'artifactSortFilter',
            'artifactSortButton',
            'artifactSortButtonLabel',
            'artifactSortMenu'
        );
    }

    const searchControl = document.querySelector('.artifact-search-control');
    const form = searchControl ? searchControl.closest('form') : null;
    const input = document.getElementById('artifactSearchInput');
    const listbox = document.getElementById('artifactSearchSuggestions');
    if (!form || !input || !listbox) return;

    let debounceTimer = 0;
    let requestController = null;
    let activeIndex = -1;

    const closeSuggestions = () => {
        listbox.hidden = true;
        listbox.replaceChildren();
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        activeIndex = -1;
    };

    const showMessage = (message) => {
        const option = document.createElement('div');
        option.className = 'artifact-search-suggestion';
        option.setAttribute('role', 'option');
        option.setAttribute('aria-disabled', 'true');
        option.textContent = message;
        listbox.replaceChildren(option);
        listbox.hidden = false;
        input.setAttribute('aria-expanded', 'true');
        activeIndex = -1;
    };

    const submitSuggestion = (name) => {
        input.value = name;
        closeSuggestions();
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    };

    const renderSuggestions = (suggestions) => {
        listbox.replaceChildren();
        activeIndex = -1;
        if (suggestions.length === 0) {
            showMessage('Không có gợi ý phù hợp.');
            return;
        }

        suggestions.forEach((suggestion, index) => {
            const option = document.createElement('button');
            option.type = 'button';
            option.className = 'artifact-search-suggestion';
            option.id = 'artifactSearchSuggestion' + index;
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', 'false');
            option.dataset.suggestionName = suggestion.name;
            const name = document.createElement('span');
            name.textContent = suggestion.name;
            option.appendChild(name);
            if (suggestion.origin) {
                const origin = document.createElement('small');
                origin.textContent = suggestion.origin;
                option.appendChild(origin);
            }
            option.addEventListener('click', () => submitSuggestion(suggestion.name));
            listbox.appendChild(option);
        });
        listbox.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    };

    const loadSuggestions = async (query) => {
        if (requestController) requestController.abort();
        requestController = new AbortController();
        const endpoint = new URL('search_suggestions.php', window.location.href);
        endpoint.searchParams.set('q', query);

        try {
            const response = await fetch(endpoint.href, { signal: requestController.signal });
            if (!response.ok) {
                throw new Error('Artifact suggestion request failed with HTTP ' + response.status);
            }
            const suggestions = await response.json();
            if (input.value.trim() === query) renderSuggestions(suggestions);
        } catch (error) {
            if (error.name === 'AbortError') return;
            console.error('Could not load artifact search suggestions:', error);
            showMessage('Không thể tải gợi ý. Bạn vẫn có thể nhấn Tìm kiếm.');
        }
    };

    input.addEventListener('input', () => {
        window.clearTimeout(debounceTimer);
        if (requestController) requestController.abort();
        const query = input.value.trim();
        closeSuggestions();
        if (query.length === 0) {
            return;
        }
        debounceTimer = window.setTimeout(() => loadSuggestions(query), 180);
    });

    input.addEventListener('keydown', (event) => {
        const options = Array.from(listbox.querySelectorAll('button[role="option"]'));
        if (event.key === 'Escape') {
            closeSuggestions();
            return;
        }
        if (options.length === 0) return;
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            if (event.key === 'ArrowDown') {
                activeIndex = (activeIndex + 1) % options.length;
            } else {
                activeIndex = activeIndex < 0
                    ? options.length - 1
                    : (activeIndex - 1 + options.length) % options.length;
            }
            options.forEach((option, index) => {
                option.setAttribute('aria-selected', index === activeIndex ? 'true' : 'false');
            });
            input.setAttribute('aria-activedescendant', options[activeIndex].id);
            options[activeIndex].scrollIntoView({ block: 'nearest' });
        } else if (event.key === 'Enter' && activeIndex >= 0) {
            event.preventDefault();
            submitSuggestion(options[activeIndex].dataset.suggestionName);
        }
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('.artifact-search-control')) closeSuggestions();
    });
    form.addEventListener('submit', closeSuggestions);
})();
</script>

<?php include 'includes/artifact-detail-modal.php'; ?>
<?php include 'includes/footer.php'; ?>
