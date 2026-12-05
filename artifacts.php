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
$artifactItems = [];
while ($artifact = $artifacts->fetch_assoc()) {
    $artifactItems[] = $artifact;
}
?>



<div class="container my-5">
    <form method="GET" class="artifact-search-form" role="search">
    <input type="hidden" name="category" value="<?= $filter_cat ?>">
    <input type="hidden" name="sort" value="<?= htmlspecialchars($sort, ENT_QUOTES, 'UTF-8') ?>">
    <section class="artifact-search-panel">
        <div class="artifact-search-heading">
            <p data-machine-translate>Bộ sưu tập bảo tàng</p>
            <h1 data-machine-translate>Bạn đang tìm hiện vật nào?</h1>
        </div>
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
    </section>
    </form>

    <div class="artifact-results-toolbar">
        <p class="text-muted artifact-results-count">
            <i class="fas fa-cubes me-1 text-warning"></i>
            <strong><?= count($artifactItems) ?></strong> <span data-machine-translate>hiện vật</span>
        </p>
        <form id="artifactFilterForm" method="get" class="artifact-filter-form">
            <?php if ($search !== ''): ?>
                <input type="hidden" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>
            <div>
                <label class="visually-hidden" for="artifactCategoryFilter" data-machine-translate>Lọc theo danh mục</label>
                <select id="artifactCategoryFilter" name="category" class="form-select"
                        aria-label="Lọc theo danh mục" data-machine-translate-attribute="aria-label">
                    <option value="0" data-machine-translate <?= $filter_cat === 0 ? 'selected' : '' ?>>Tất cả danh mục</option>
                    <?php if ($categories !== null): ?>
                        <?php while ($category = $categories->fetch_assoc()): ?>
                            <option value="<?= (int) $category['id'] ?>" <?= $filter_cat === (int) $category['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string) $category['name'], ENT_QUOTES, 'UTF-8') ?>
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div>
                <label class="visually-hidden" for="artifactSortFilter" data-machine-translate>Sắp xếp hiện vật</label>
                <select id="artifactSortFilter" name="sort" class="form-select"
                        aria-label="Sắp xếp hiện vật" data-machine-translate-attribute="aria-label">
                    <option value="newest" data-machine-translate <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                    <option value="az" data-machine-translate <?= $sort === 'az' ? 'selected' : '' ?>>A đến Z</option>
                    <option value="za" data-machine-translate <?= $sort === 'za' ? 'selected' : '' ?>>Z đến A</option>
                </select>
            </div>
            <noscript><button type="submit" class="btn btn-outline-warning" data-machine-translate>Áp dụng</button></noscript>
        </form>
    </div>

    <!-- Danh sách hiện vật -->
    <?php if (count($artifactItems) > 0): ?>
        <div class="artifact-page-gallery">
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
                        $artifactImage = !empty($a['image'])
                            && is_file(__DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'artifacts' . DIRECTORY_SEPARATOR . basename($a['image']));
                        ?>
                        <a href="artifact_detail.php?id=<?= (int) $a['id'] ?>"
                           class="artifact-page-tile"
                           data-artifact-detail-modal
                           aria-label="Xem chi tiết: <?= htmlspecialchars($artifactName, ENT_QUOTES, 'UTF-8') ?>"
                           data-machine-translate-attribute="aria-label">
                            <?php if ($artifactImage): ?>
                                <img src="uploads/artifacts/<?= htmlspecialchars(basename($a['image']), ENT_QUOTES, 'UTF-8') ?>"
                                     alt="<?= htmlspecialchars($artifactName, ENT_QUOTES, 'UTF-8') ?>"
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
    <?php else: ?>
        <div class="text-center py-5">
            <i class="fas fa-box-open fa-3x text-muted mb-3"></i>
            <p class="text-muted" data-machine-translate>Không tìm thấy hiện vật nào.</p>
        </div>
    <?php endif; ?>
</div>

<style>
    .artifact-search-panel {
        display: grid;
        grid-template-columns: minmax(0, .8fr) minmax(0, 1.5fr);
        align-items: center;
        gap: clamp(1.25rem, 4vw, 3rem);
        padding: clamp(1.25rem, 3vw, 2rem) 0 1.6rem;
        border-bottom: 1px solid rgba(48,40,23,.28);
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
            grid-template-columns: 1fr;
            gap: 1.1rem;
            padding: 1rem 0 1.25rem;
        }
        .artifact-search-heading h1 { font-size: clamp(2rem, 10vw, 2.8rem); }
        .artifact-results-toolbar {
            align-items: stretch;
            flex-direction: column;
        }
        .artifact-filter-form { justify-content: stretch; }
        .artifact-filter-form > div { min-width: 0; flex: 1 1 0; }
        .artifact-filter-form .form-select { width: 100%; min-width: 0; }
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
        .artifact-page-tile img {
            transition: none;
        }
    }
</style>

<script>
(() => {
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
