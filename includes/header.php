<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$museumHotline = '0294.3842.188';
if (isset($conn) && $conn instanceof mysqli) {
    $settingsTable = $conn->query("SHOW TABLES LIKE 'site_settings'");
    if ($settingsTable && $settingsTable->num_rows > 0) {
        $hotlineQuery = $conn->prepare(
            "SELECT setting_value FROM site_settings WHERE setting_key = 'phone' LIMIT 1"
        );
        if ($hotlineQuery && $hotlineQuery->execute()) {
            $hotlineSetting = $hotlineQuery->get_result()->fetch_assoc();
            if ($hotlineSetting && trim($hotlineSetting['setting_value']) !== '') {
                $museumHotline = trim($hotlineSetting['setting_value']);
            }
        }
        if ($hotlineQuery) {
            $hotlineQuery->close();
        }
    }
}
$hotlineTel = preg_replace('/[^0-9+]/', '', $museumHotline);
if (isset($conn) && $conn instanceof mysqli) {
    require_once __DIR__ . '/visitor_tracking.php';
    museum_track_public_visit($conn);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title data-machine-translate><?php echo $page_title ?? 'Bảo Tàng Văn Hóa Dân Tộc Khmer'; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Lobster&family=Noto+Sans:wght@400;600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="includes/page-transition.css">
    <style>
        :root {
            --gold: #C8961E;
            --gold-dark: #a07010;
            --gold-light: #f0c040;
            --dark: #1a1a1a;
        }
        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background-color: #fdf6e3;
            font-family: 'Noto Sans', 'Segoe UI', Arial, sans-serif;
        }
        body > footer {
            margin-top: auto;
        }
        /* Navbar */
        .navbar-custom {
            position: relative;
            z-index: 1020;
            background: linear-gradient(110deg, #a07010, #c8961e 48%, #d2a12b);
            box-shadow: 0 3px 14px rgba(67, 45, 8, .2);
        }
        .navbar-custom > .container { justify-content: center; }
        .navbar-custom .navbar-brand {
            margin: 0;
            padding: .8rem 0;
            color: #fff !important;
            font-family: 'Lobster', 'Brush Script MT', cursive;
            font-size: clamp(1.05rem, 3vw, 1.8rem);
            font-weight: 400 !important;
            letter-spacing: .025em;
            line-height: 1.2;
            text-align: center;
            text-shadow: 0 2px 3px rgba(74, 42, 4, .3);
        }
        .navbar-custom .navbar-brand,
        .navbar-custom .nav-link {
            color: #fff !important;
        }
        .navbar-custom .nav-link:hover {
            color: var(--dark) !important;
        }
        .navbar-custom .dropdown-menu {
            background: #2d2010;
            border: 1px solid var(--gold-dark);
            margin-top: 4px;
            border-radius: 8px;
            box-shadow: 0 6px 20px rgba(0,0,0,0.4);
        }
        .navbar-custom .dropdown-item {
            color: #f0d88a;
            font-size: 0.9rem;
            padding: 8px 16px;
        }
        .navbar-custom .dropdown-item:hover {
            background: rgba(200,150,30,0.25);
            color: #fff;
        }
        .navbar-custom .language-picker .form-select {
            min-width: 120px;
            color: #fff;
            background-color: transparent;
            border-color: rgba(255,255,255,.8);
        }
        .navbar-custom .language-picker .form-select option {
            color: #212529;
            background-color: #fff;
        }
        /* Mobile menu */
        @media (max-width: 991px) {
            .navbar-custom .navbar-collapse {
                background: #fff;
                border-radius: 12px;
                padding: 8px 0 12px;
                margin-top: 6px;
                box-shadow: 0 8px 24px rgba(0,0,0,0.16);
            }
            .navbar-custom .navbar-nav,
            .navbar-custom .navbar-nav .nav-item {
                width: 100%;
            }
            .navbar-custom .nav-link {
                padding: 11px 20px !important;
                border-bottom: 1px solid rgba(200,150,30,0.18);
                font-size: 0.97rem;
                color: #333 !important;
            }
            .navbar-custom .nav-link:hover {
                color: var(--gold-dark) !important;
                background: rgba(200,150,30,0.06);
            }
            .navbar-custom .navbar-nav .nav-item > .btn {
                display: block;
                width: calc(100% - 40px);
                margin: 8px 20px !important;
                padding: 10px 12px;
                text-align: left;
                color: #fff !important;
                background: var(--gold);
                border-color: var(--gold-dark);
            }
            .navbar-custom .language-picker {
                display: flex;
                justify-content: flex-end;
                padding: 10px 20px 2px;
            }
            .navbar-custom .language-picker .form-select {
                width: min(100%, 220px);
                color: #333;
                background-color: #fff;
                border-color: var(--gold);
            }
            /* Dropdown trên mobile mở thẳng, không cần hover */
            .navbar-custom .dropdown-menu {
                background: rgba(255,255,255,0.05);
                border: none;
                border-radius: 0;
                box-shadow: none;
                padding: 0;
                margin: 0;
            }
            .navbar-custom .dropdown-item {
                padding: 10px 36px;
                border-bottom: 1px solid rgba(200,150,30,0.1);
                font-size: 0.9rem;
            }
            .navbar-custom .dropdown-item:last-child {
                border-bottom: none;
            }
            .navbar-custom .dropdown-toggle::after {
                float: right;
                margin-top: 6px;
            }
        }
        @media (max-width: 575.98px) {
            .navbar-custom .navbar-brand {
                min-width: 0;
                font-size: clamp(1rem, 5vw, 1.35rem);
                white-space: nowrap;
            }
        }
        @media (min-width: 992px) {
            .navbar-custom .navbar-collapse {
                order: 1;
            }
            .navbar-custom [data-site-language] {
                order: 2;
                margin-left: 0.75rem !important;
                margin-right: 0 !important;
            }
        }
            .museum-quick-tools {
                position: fixed;
                z-index: 1040;
                right: max(1rem, env(safe-area-inset-right));
                bottom: max(1rem, env(safe-area-inset-bottom));
                display: flex;
                flex-direction: column;
                align-items: flex-end;
            }
            body.modal-open .museum-quick-tools {
                display: none !important;
            }
            .museum-quick-tools-toggle {
                position: relative;
                display: grid;
                width: 68px;
                height: 68px;
                place-items: center;
                border: 2px solid #fff4cf;
                border-radius: 50%;
                background: radial-gradient(circle at 35% 25%, #f5d477, #c8961e 58%, #9a6410);
                color: #382508;
                box-shadow: 0 7px 22px rgba(51, 35, 7, .35), 0 0 0 5px rgba(240, 192, 64, .2);
                cursor: grab;
                touch-action: none;
                user-select: none;
                transition: transform .2s ease, box-shadow .2s ease;
            }
            .museum-quick-tools-toggle.is-dragging {
                cursor: grabbing;
                transform: none;
                transition: none;
            }
            .museum-quick-tools-toggle::after {
                position: absolute;
                right: 3px;
                bottom: 0;
                width: 17px;
                height: 15px;
                border-right: 2px solid #fff4cf;
                border-bottom: 2px solid #fff4cf;
                border-radius: 0 0 10px 0;
                background: #c8961e;
                clip-path: polygon(0 0, 100% 35%, 15% 100%);
                content: "";
            }
            .museum-quick-tools-toggle:hover,
            .museum-quick-tools-toggle:focus-visible {
                transform: translateY(-3px);
                box-shadow: 0 10px 25px rgba(51, 35, 7, .4), 0 0 0 7px rgba(240, 192, 64, .24);
            }
            .museum-quick-tools-toggle:focus-visible {
                outline: 3px solid #fff;
                outline-offset: 4px;
            }
            .museum-quick-tools-toggle .chhan-mask-icon {
                width: 43px;
                height: 43px;
                object-fit: contain;
                pointer-events: none;
            }
            .museum-quick-tools-menu {
                position: absolute;
                right: 0;
                bottom: 86px;
                width: min(245px, calc(100vw - 24px));
                padding: 0 .1rem;
                transform-origin: bottom right;
                animation: museum-quick-tools-pop .2s ease-out both;
            }
            .museum-quick-tools-menu[hidden] { display: none !important; }
            .museum-quick-tools-menu--below {
                top: 86px;
                bottom: auto;
                transform-origin: top right;
            }
            .museum-quick-tools-list {
                position: relative;
                display: grid;
                gap: .3rem;
                padding: .2rem 0;
            }
            .museum-quick-tools-list::before {
                position: absolute;
                top: 16px;
                bottom: 16px;
                left: 14px;
                border-left: 1px dashed rgba(160, 112, 16, .5);
                content: "";
            }
            .museum-quick-tools-action {
                position: relative;
                display: grid;
                grid-template-columns: 28px 20px minmax(0, 1fr);
                min-height: 38px;
                align-items: center;
                gap: .4rem;
                padding: .2rem .4rem;
                border: 0;
                border-radius: 999px;
                background: rgba(255, 251, 235, .96);
                color: #382f20;
                text-align: left;
                text-decoration: none;
                box-shadow: 0 3px 12px rgba(51, 35, 7, .2);
                transition: background .2s ease, transform .2s ease, box-shadow .2s ease;
            }
            .museum-quick-tools-action:hover,
            .museum-quick-tools-action:focus-visible {
                background: #fffdf6;
                color: #5b3b0d;
                transform: translateX(-3px);
                box-shadow:
                    0 0 0 2px rgba(255,244,204,.96),
                    0 0 14px 4px rgba(255,194,41,.78),
                    0 0 28px 8px rgba(255,166,0,.4),
                    0 5px 16px rgba(51,35,7,.24);
            }
            .museum-quick-tools-action:focus-visible {
                outline: 2px solid #a07010;
                outline-offset: 1px;
            }
            .museum-quick-tools-arrow {
                z-index: 1;
                display: grid;
                width: 27px;
                height: 27px;
                place-items: center;
                border: 1px solid #e8d59f;
                border-radius: 50%;
                background: #fff7e2;
                color: #a07010;
                font-size: .7rem;
            }
            .museum-quick-tools-icon {
                color: #a07010;
                text-align: center;
            }
            .museum-quick-tools-action strong { display: block; font-size: .82rem; }
            .museum-quick-tools-language {
                display: grid;
                grid-template-columns: 28px 20px minmax(0, 1fr);
                min-height: 38px;
                align-items: center;
                gap: .4rem;
                padding: .2rem .4rem;
                border: 0;
                border-radius: 999px;
                background: rgba(255, 251, 235, .96);
                box-shadow: 0 3px 12px rgba(51, 35, 7, .2);
                transition: background .2s ease, transform .2s ease, box-shadow .2s ease;
            }
            .museum-quick-tools-language:hover,
            .museum-quick-tools-language:focus-within {
                background: #fffdf6;
                transform: translateX(-3px);
                box-shadow:
                    0 0 0 2px rgba(255,244,204,.96),
                    0 0 14px 4px rgba(255,194,41,.78),
                    0 0 28px 8px rgba(255,166,0,.4),
                    0 5px 16px rgba(51,35,7,.24);
            }
            .museum-quick-tools-language .form-select {
                min-width: 0;
                border-color: rgba(160, 112, 16, .32);
                color: #382f20;
            }
            @keyframes museum-quick-tools-pop {
                from { opacity: 0; transform: translateY(8px) scale(.96); }
                to { opacity: 1; transform: translateY(0) scale(1); }
            }
            @media (max-width: 420px) {
                .museum-quick-tools { right: 12px; bottom: 16px; }
                .museum-quick-tools-toggle { width: 60px; height: 60px; }
                .museum-quick-tools-menu:not(.museum-quick-tools-menu--below) { bottom: 76px; }
                .museum-quick-tools-menu--below { top: 76px; }
            }
            @media (prefers-reduced-motion: reduce) {
                .museum-quick-tools-toggle,
                .museum-quick-tools-action,
                .museum-quick-tools-language { transition: none; }
                .museum-quick-tools-menu { animation: none; }
            }
        /* Headings & text */
        .text-primary-custom { color: var(--gold) !important; }
        .text-gold { color: var(--gold) !important; }
        /* Backgrounds */
        .bg-primary-custom { background-color: var(--gold) !important; }
        .bg-gold-light { background-color: #fdf0d0 !important; }
        /* Buttons */
        .btn-primary-custom, .btn-warning {
            background-color: var(--gold);
            border-color: var(--gold-dark);
            color: #fff !important;
        }
        .btn-primary-custom:hover, .btn-warning:hover {
            background-color: var(--gold-dark);
            border-color: var(--gold-dark);
        }
        .btn-outline-danger { border-color: var(--gold); color: var(--gold) !important; }
        .btn-outline-danger:hover { background-color: var(--gold); color: #fff !important; }
        /* Badges */
        .badge.bg-warning { background-color: var(--gold) !important; color: #fff !important; }
        .badge.bg-danger  { background-color: var(--gold-dark) !important; color: #fff !important; }
        /* Cards */
        .card-hover {
            transition: transform .25s cubic-bezier(.2,.8,.2,1), box-shadow .25s ease, filter .25s ease;
        }
        .card-hover:hover,
        .card-hover:focus-within {
            transform: translateY(-6px) scale(1.015);
            box-shadow: 0 14px 28px rgba(200,150,30,.4), 0 0 0 1px rgba(200,150,30,.45);
            filter: brightness(1.04) drop-shadow(0 8px 10px rgba(200,150,30,.22));
        }
        .artifact-card-hover {
            transition: transform .25s cubic-bezier(.2,.8,.2,1), box-shadow .25s ease, filter .25s ease;
        }
        .artifact-card-hover:hover,
        .artifact-card-hover:focus-within {
            box-shadow:
                0 0 0 2px rgba(255,244,204,.95),
                0 0 12px 4px rgba(255,194,41,.9),
                0 0 30px 8px rgba(255,166,0,.62),
                0 16px 30px rgba(120,76,0,.4) !important;
            filter: brightness(1.08);
        }
        @media (prefers-reduced-motion: reduce) {
            .card-hover, .artifact-card-hover { transition: none; }
        }
        /* Stats bar */
        .bg-primary-custom h2 { color: #fff !important; }
        /* Section titles */
        h3.text-primary-custom { border-left: 4px solid var(--gold); padding-left: 10px; }
        /* Star rating */
        .star-rating { color: var(--gold); }
        /* Carousel */
        .carousel-bg {
            height: 400px;
            background-size: cover;
            background-position: center center;
            background-repeat: no-repeat;
            position: relative;
            display: flex;
            align-items: flex-end;
            justify-content: center;
        }
        .carousel-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(to bottom, rgba(0,0,0,0.05) 40%, rgba(0,0,0,0.65) 100%);
        }
        .carousel-caption-custom {
            position: absolute;
            z-index: 2;
            top: 50%;
            transform: translateY(-50%);
            left: 0;
            right: 0;
            text-align: center;
            color: white;
            padding: 0 30px;
        }

        .carousel-caption-custom h1 {
            font-family: 'Noto Sans', 'Segoe UI', Arial, sans-serif;
            font-size: 1.5rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-shadow: 1px 2px 8px rgba(0,0,0,0.95);
            margin-bottom: 6px;
            color: #f5dfa0;
        }
        .carousel-caption-custom p {
            font-family: 'Noto Sans', 'Segoe UI', Arial, sans-serif;
            font-style: normal;
            font-size: 0.92rem;
            letter-spacing: 0.06em;
            text-shadow: 1px 1px 4px rgba(0,0,0,0.9);
            margin-bottom: 0;
            color: #e8d08a;
        }
        /* Footer */
        footer {
            background-color: var(--gold);
            color: #fff;
            padding: 40px 0 20px;
            margin-top: 60px;
        }
        footer .text-secondary,
        footer .footer-muted,
        footer .text-warning { color: #fff !important; }
        footer a { color: #fff !important; }
        footer a:hover { color: #fff !important; }
        footer h5, footer h6 { color: #fff !important; }
        footer hr { border-color: rgba(255,255,255,.5) !important; }
        @media (max-width: 576px) {
            .carousel-bg { height: 250px; }
            .carousel-caption-custom h1 { font-size: 1.2rem; }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php"
               data-machine-translate>
                Bảo tàng Văn hóa Dân tộc Khmer
            </a>
        </div>
    </nav>
    <aside class="museum-quick-tools" id="museumQuickTools">
        <section class="museum-quick-tools-menu" id="museumQuickToolsMenu" aria-label="Tiện ích nhanh" hidden>
            <div class="museum-quick-tools-list">
                <a class="museum-quick-tools-action" href="./review.php" data-quick-tools-close>
                    <span class="museum-quick-tools-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
                    <i class="fas fa-star museum-quick-tools-icon" aria-hidden="true"></i>
                    <strong data-machine-translate>Đánh giá bảo tàng</strong>
                </a>
                <button class="museum-quick-tools-action w-100" type="button"
                        data-bs-toggle="modal" data-bs-target="#artifactQrScannerModal"
                        data-quick-tools-close>
                    <span class="museum-quick-tools-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
                    <i class="fas fa-qrcode museum-quick-tools-icon" aria-hidden="true"></i>
                    <strong data-machine-translate>Quét QR hiện vật</strong>
                </button>
                <a class="museum-quick-tools-action" href="register.php" data-quick-tools-close>
                    <span class="museum-quick-tools-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
                    <i class="fas fa-calendar-check museum-quick-tools-icon" aria-hidden="true"></i>
                    <strong data-machine-translate>Đăng ký tham quan</strong>
                </a>
                <a class="museum-quick-tools-action" href="tel:<?= htmlspecialchars($hotlineTel, ENT_QUOTES, 'UTF-8') ?>">
                    <span class="museum-quick-tools-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
                    <i class="fas fa-phone museum-quick-tools-icon" aria-hidden="true"></i>
                    <strong data-machine-translate>Gọi hotline</strong>
                </a>
                <div class="museum-quick-tools-language">
                    <span class="museum-quick-tools-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
                    <i class="fas fa-language museum-quick-tools-icon" aria-hidden="true"></i>
                    <label class="visually-hidden" for="siteLanguage" data-machine-translate>Chọn ngôn ngữ</label>
                    <select id="siteLanguage" class="form-select form-select-sm"
                            data-site-language aria-label="Chọn ngôn ngữ">
                        <option value="vi">Tiếng Việt</option>
                        <option value="en">English</option>
                        <option value="km">ភាសាខ្មែរ</option>
                    </select>
                </div>
            </div>
        </section>
        <button class="museum-quick-tools-toggle" id="museumQuickToolsToggle" type="button"
                aria-controls="museumQuickToolsMenu" aria-expanded="false" aria-label="Mở tiện ích bảo tàng"
                title="Nhấn đúp để chọn khung check-in, nhấn giữ để về trang chủ">
            <img class="chhan-mask-icon" src="images/chhan-mask.svg" alt="" draggable="false">
        </button>
    </aside>
    <script>
    (() => {
        const quickTools = document.getElementById('museumQuickTools');
        const toggle = document.getElementById('museumQuickToolsToggle');
        const menu = document.getElementById('museumQuickToolsMenu');
        if (!quickTools || !toggle || !menu) return;

        let lastToggleClickAt = 0;
        let activeDrag = null;
        let suppressNextToggleClick = false;
        let suppressToggleClickTimer = 0;
        let longPressTimer = 0;
        const updateMenuPlacement = () => {
            const bounds = quickTools.getBoundingClientRect();
            const menuWidth = parseFloat(window.getComputedStyle(menu).width) || 0;
            const maxMenuLeft = Math.max(12, window.innerWidth - menuWidth - 12);
            const preferLeftAlignment = bounds.left + bounds.width / 2 < window.innerWidth / 2;
            const preferredMenuLeft = preferLeftAlignment ? bounds.left : bounds.right - menuWidth;
            const menuLeft = Math.max(12, Math.min(maxMenuLeft, preferredMenuLeft));
            const openBelow = bounds.top + bounds.height / 2 < window.innerHeight / 2;
            menu.style.left = (menuLeft - bounds.left) + 'px';
            menu.style.right = 'auto';
            menu.classList.toggle('museum-quick-tools-menu--below', openBelow);
        };
        const positionQuickTools = (left, top) => {
            const bounds = quickTools.getBoundingClientRect();
            const maxLeft = Math.max(8, window.innerWidth - bounds.width - 8);
            const maxTop = Math.max(8, window.innerHeight - bounds.height - 8);
            quickTools.style.left = Math.max(8, Math.min(maxLeft, left)) + 'px';
            quickTools.style.top = Math.max(8, Math.min(maxTop, top)) + 'px';
            quickTools.style.right = 'auto';
            quickTools.style.bottom = 'auto';
            updateMenuPlacement();
        };
        const setMenuOpen = open => {
            menu.hidden = !open;
            toggle.setAttribute('aria-expanded', String(open));
            toggle.setAttribute('aria-label', open ? 'Đóng tiện ích bảo tàng' : 'Mở tiện ích bảo tàng');
            if (open) updateMenuPlacement();
        };

        toggle.addEventListener('pointerdown', event => {
            if (event.isPrimary === false || (event.pointerType === 'mouse' && event.button !== 0)) return;
            const bounds = quickTools.getBoundingClientRect();
            const pointerId = event.pointerId;
            activeDrag = {
                pointerId,
                startX: event.clientX,
                startY: event.clientY,
                startLeft: bounds.left,
                startTop: bounds.top,
                moved: false,
                longPressed: false
            };
            toggle.setPointerCapture(event.pointerId);
            window.clearTimeout(longPressTimer);
            longPressTimer = window.setTimeout(() => {
                if (!activeDrag || activeDrag.pointerId !== pointerId || activeDrag.moved) return;
                activeDrag.longPressed = true;
                suppressNextToggleClick = true;
                window.clearTimeout(suppressToggleClickTimer);
                suppressToggleClickTimer = window.setTimeout(() => {
                    suppressNextToggleClick = false;
                }, 800);
                lastToggleClickAt = 0;
                setMenuOpen(false);
                window.location.assign('index.php');
            }, 700);
        });
        toggle.addEventListener('pointermove', event => {
            if (!activeDrag || activeDrag.pointerId !== event.pointerId) return;
            const deltaX = event.clientX - activeDrag.startX;
            const deltaY = event.clientY - activeDrag.startY;
            if (!activeDrag.moved && Math.abs(deltaX) + Math.abs(deltaY) < 6) return;
            if (!activeDrag.moved) {
                activeDrag.moved = true;
                window.clearTimeout(longPressTimer);
                toggle.classList.add('is-dragging');
                setMenuOpen(false);
            }
            positionQuickTools(activeDrag.startLeft + deltaX, activeDrag.startTop + deltaY);
            event.preventDefault();
        });
        const finishQuickToolsDrag = event => {
            if (!activeDrag || activeDrag.pointerId !== event.pointerId) return;
            const wasDragged = activeDrag.moved;
            const wasLongPressed = activeDrag.longPressed;
            window.clearTimeout(longPressTimer);
            activeDrag = null;
            toggle.classList.remove('is-dragging');
            if (wasDragged || wasLongPressed) {
                suppressNextToggleClick = true;
                window.clearTimeout(suppressToggleClickTimer);
                suppressToggleClickTimer = window.setTimeout(() => {
                    suppressNextToggleClick = false;
                }, 500);
                lastToggleClickAt = 0;
            }
        };
        toggle.addEventListener('pointerup', finishQuickToolsDrag);
        toggle.addEventListener('pointercancel', finishQuickToolsDrag);
        toggle.addEventListener('click', event => {
            if (suppressNextToggleClick) {
                suppressNextToggleClick = false;
                window.clearTimeout(suppressToggleClickTimer);
                event.preventDefault();
                return;
            }
            const now = Date.now();
            if (event.detail > 1 || now - lastToggleClickAt < 450) {
                lastToggleClickAt = 0;
                setMenuOpen(false);
                window.location.assign('scan_artifact.php#checkin-frame-title');
                return;
            }
            lastToggleClickAt = now;
            setMenuOpen(toggle.getAttribute('aria-expanded') !== 'true');
        });
        quickTools.querySelectorAll('[data-quick-tools-close]').forEach(action => {
            action.addEventListener('click', () => setMenuOpen(false));
        });
        document.addEventListener('click', event => {
            if (!quickTools.contains(event.target)) {
                setMenuOpen(false);
            }
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape' && !menu.hidden) {
                setMenuOpen(false);
                toggle.focus();
            }
        });
        window.addEventListener('resize', () => {
            if (quickTools.style.left !== '') {
                const bounds = quickTools.getBoundingClientRect();
                positionQuickTools(bounds.left, bounds.top);
            } else if (!menu.hidden) {
                updateMenuPlacement();
            }
        });
    })();
    </script>
