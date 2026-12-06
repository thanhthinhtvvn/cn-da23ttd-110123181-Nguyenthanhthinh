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
$currentPublicPage = basename($_SERVER['SCRIPT_NAME'] ?? '');
$isMuseumHomepage = $currentPublicPage === 'index.php';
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
    <meta name="theme-color" content="#C8961E">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Bảo tàng Khmer">
    <title data-machine-translate><?php echo $page_title ?? 'Bảo Tàng Văn Hóa Dân Tộc Khmer'; ?></title>
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <link rel="icon" type="image/png" sizes="192x192" href="/icons/icon-192.png">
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
            position: sticky;
            top: 0;
            z-index: 1020;
            background: #fff;
            border-bottom: 1px solid #e8e5db;
        }
        .navbar-custom > .container {
            justify-content: space-between;
            gap: .75rem;
        }
        .navbar-custom .navbar-brand {
            min-width: 0;
            flex: 0 1 auto;
            margin: 0;
            padding: .8rem 0;
            color: #294631 !important;
            font-family: 'Noto Sans', 'Segoe UI', Arial, sans-serif;
            font-size: clamp(.95rem, 1.5vw, 1.1rem);
            font-weight: 600 !important;
            letter-spacing: .025em;
            line-height: 1.2;
            text-align: left;
            text-decoration: none;
        }
        .navbar-custom .language-picker {
            display: flex;
            flex: 0 0 auto;
            align-items: center;
            gap: .45rem;
            margin-left: .25rem;
            padding: .15rem .5rem;
            border: 1px solid #e5dfcd;
            border-radius: 999px;
            color: #80600f;
            background: #fbfaf6;
            transition: box-shadow .15s ease, border-color .15s ease;
        }
        .navbar-custom .language-picker:focus-within {
            border-color: var(--gold);
            box-shadow: 0 0 0 2px rgba(200, 150, 30, .2);
        }
        .navbar-custom .navbar-collapse {
            flex-grow: 1;
            justify-content: center;
        }
        .navbar-custom .navbar-nav {
            gap: .15rem;
        }
        .navbar-custom .nav-link {
            position: relative;
            padding: .75rem .5rem !important;
            color: #294631 !important;
            font-size: .8rem;
            font-weight: 600;
            letter-spacing: .045em;
            text-transform: uppercase;
            white-space: nowrap;
        }
        .navbar-custom .nav-link::after {
            position: absolute;
            right: .5rem;
            bottom: .35rem;
            left: .5rem;
            height: 2px;
            border-radius: 2px;
            background: var(--gold);
            content: "";
            transform: scaleX(0);
            transform-origin: center;
            transition: transform .18s ease;
        }
        .navbar-custom .nav-link:hover:not(.is-active),
        .navbar-custom .nav-link:focus-visible:not(.is-active) {
            color: #80600f !important;
        }
        .navbar-custom .nav-link:hover::after,
        .navbar-custom .nav-link:focus-visible::after,
        .navbar-custom .nav-link.is-active::after,
        .navbar-custom .nav-link:active::after {
            transform: scaleX(1);
        }
        .navbar-custom .nav-link.is-active {
            color: #294631 !important;
        }
        .navbar-custom .nav-action-button {
            border: 0;
            background: transparent;
            font-size: .8rem;
            font-weight: 600;
        }
        .navbar-custom .language-picker .form-select {
            min-width: 120px;
            padding: .25rem 1.65rem .25rem .2rem;
            border: 0;
            border-radius: 0;
            color: #44391e;
            background-color: transparent;
            box-shadow: none;
        }
        .navbar-custom .language-picker .form-select option {
            color: #212529;
            background-color: #fff;
        }
        /* Mobile menu */
        @media (max-width: 1199.98px) {
            .navbar-custom > .container {
                flex-wrap: wrap;
            }
            .navbar-custom .navbar-brand {
                order: 0;
                flex: 1 1 0;
            }
            .navbar-custom .navbar-toggler {
                order: 1;
                margin-left: auto;
            }
            .navbar-custom .language-picker {
                order: 2;
                margin-left: .25rem;
            }
            .navbar-custom .navbar-collapse {
                order: 3;
                flex-basis: 100%;
                background: #fff;
                border-radius: 12px;
                padding: 8px 0 12px;
                margin-top: 6px;
                box-shadow: 0 8px 24px rgba(38, 48, 34, .12);
            }
            .navbar-custom .navbar-nav,
            .navbar-custom .navbar-nav .nav-item {
                width: 100%;
            }
            .navbar-custom .nav-link {
                display: block;
                width: 100%;
                padding: 11px 20px !important;
                border-bottom: 1px solid #f0ead9;
                font-size: 0.97rem;
                color: #294631 !important;
                text-align: left;
            }
            .navbar-custom .nav-link:hover:not(.is-active),
            .navbar-custom .nav-link:focus-visible:not(.is-active),
            .navbar-custom .nav-link:active {
                color: #212529 !important;
                background: #fff !important;
            }
            .navbar-custom .nav-link.is-active {
                color: #212529 !important;
                background: #fff !important;
            }
            .navbar-custom .nav-link:not(.is-active)::after {
                display: none;
            }
            .navbar-custom .nav-link.is-active::after {
                display: block;
                right: 20px;
                bottom: 0;
                left: 20px;
            }
        }
        @media (max-width: 575.98px) {
            .navbar-custom .navbar-brand {
                max-width: 42%;
                font-size: clamp(.8rem, 3.8vw, 1.1rem);
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .navbar-custom .language-picker .form-select {
                width: 88px;
                min-width: 88px;
                padding-left: .2rem;
                padding-right: 1.5rem;
                font-size: .75rem;
            }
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
<body<?= $isMuseumHomepage ? ' class="museum-homepage"' : '' ?>>
    <nav class="navbar navbar-expand-xl navbar-light navbar-custom">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <span data-machine-translate>Bảo tàng Văn hóa Dân tộc Khmer</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse"
                    data-bs-target="#publicNavbar" aria-controls="publicNavbar"
                    aria-expanded="false" aria-label="Mở menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="publicNavbar">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link<?= $currentPublicPage === 'review.php' ? ' is-active' : '' ?>"
                           href="./review.php"<?= $currentPublicPage === 'review.php' ? ' aria-current="page"' : '' ?>>
                            <span data-machine-translate>Đánh giá bảo tàng</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <button class="nav-link nav-action-button" type="button"
                                data-bs-toggle="modal" data-bs-target="#artifactQrScannerModal"
                                data-qr-nav-trigger>
                            <span data-machine-translate>Quét QR hiện vật</span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link<?= $currentPublicPage === 'register.php' ? ' is-active' : '' ?>"
                           href="register.php"<?= $currentPublicPage === 'register.php' ? ' aria-current="page"' : '' ?>>
                            <span data-machine-translate>Đăng ký tham quan</span>
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="tel:<?= htmlspecialchars($hotlineTel, ENT_QUOTES, 'UTF-8') ?>">
                            <span data-machine-translate>Gọi hotline</span>
                        </a>
                    </li>
                </ul>
            </div>
            <div class="language-picker">
                <label class="visually-hidden" for="siteLanguage" data-machine-translate>Chọn ngôn ngữ</label>
                <select id="siteLanguage" class="form-select form-select-sm"
                        data-site-language aria-label="Chọn ngôn ngữ"
                        data-machine-translate-attribute="aria-label">
                    <option value="vi">Tiếng Việt</option>
                    <option value="en">English</option>
                    <option value="km">ភាសាខ្មែរ</option>
                </select>
            </div>
        </div>
    </nav>
    <script>
    (() => {
        const qrNavTrigger = document.querySelector('[data-qr-nav-trigger]');
        if (!qrNavTrigger) return;
        document.addEventListener('shown.bs.modal', event => {
            if (event.target && event.target.id === 'artifactQrScannerModal') {
                qrNavTrigger.classList.add('is-active');
            }
        });
        document.addEventListener('hidden.bs.modal', event => {
            if (event.target && event.target.id === 'artifactQrScannerModal') {
                qrNavTrigger.classList.remove('is-active');
            }
        });
    })();
    </script>
    <audio id="museumNarrationAudio" preload="none"></audio>
    <div id="museumPageContent">
