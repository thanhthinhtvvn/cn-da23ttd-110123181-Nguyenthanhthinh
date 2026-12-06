<?php
$footerSettings = [
    'museum_name' => 'Bảo Tàng Văn Hóa Dân Tộc Khmer',
    'description' => 'Đưa bảo tàng lên không gian mạng chính là mở rộng cánh cửa trái tim văn hóa đến với mọi miền Tổ quốc và bạn bè quốc tế.',
    'facebook_url' => '',
    'youtube_url' => '',
    'opening_days' => 'Thứ hai - Chủ nhật',
    'opening_hours' => '07:00 - 11:00, 13:00 - 17:00',
    'address' => 'Nguyễn Du, khóm 3, phường Nguyệt Hóa, tỉnh Vĩnh Long',
    'map_url' => 'https://www.google.com/maps?q=B%E1%BA%A3o%20t%C3%A0ng%20V%C4%83n%20h%C3%B3a%20D%C3%A2n%20t%E1%BB%99c%20Khmer%20t%E1%BB%89nh%20V%C4%A9nh%20Long&output=embed',
    'phone' => '0294.3842.188',
    'email' => 'baotangvhdtkhmer@gmail.com',
    'website' => 'https://baotangkhmer.free.je/?i=1',
    'copyright' => '© 2026 Bảo tàng Văn hóa Dân tộc Khmer tỉnh Vĩnh Long.',
];

if (isset($conn) && $conn instanceof mysqli) {
    $settingsTable = $conn->query("SHOW TABLES LIKE 'site_settings'");
    if ($settingsTable && $settingsTable->num_rows > 0) {
        $settingsResult = $conn->query('SELECT setting_key, setting_value FROM site_settings');
        if (!$settingsResult) {
            error_log('Footer settings query failed: ' . $conn->error);
        } else {
            while ($setting = $settingsResult->fetch_assoc()) {
                if (array_key_exists($setting['setting_key'], $footerSettings)) {
                    $footerSettings[$setting['setting_key']] = $setting['setting_value'];
                }
            }
        }
    }
}

$footerEscape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$locationDestination = trim($footerSettings['museum_name'] . ', ' . $footerSettings['address']);
$facebookUrl = filter_var($footerSettings['facebook_url'], FILTER_VALIDATE_URL)
    && in_array(strtolower((string) parse_url($footerSettings['facebook_url'], PHP_URL_SCHEME)), ['http', 'https'], true)
    ? $footerSettings['facebook_url']
    : null;
$youtubeUrl = filter_var($footerSettings['youtube_url'], FILTER_VALIDATE_URL)
    && in_array(strtolower((string) parse_url($footerSettings['youtube_url'], PHP_URL_SCHEME)), ['http', 'https'], true)
    ? $footerSettings['youtube_url']
    : null;
$mapUrl = null;
if (filter_var($footerSettings['map_url'], FILTER_VALIDATE_URL)) {
    $mapScheme = strtolower((string) parse_url($footerSettings['map_url'], PHP_URL_SCHEME));
    $mapHost = strtolower((string) parse_url($footerSettings['map_url'], PHP_URL_HOST));
    if (in_array($mapScheme, ['http', 'https'], true)
        && in_array($mapHost, ['www.google.com', 'maps.google.com', 'google.com'], true)) {
        $mapUrl = $footerSettings['map_url'];
    }
}
?>
    </div>
    <footer class="<?= !empty($isAdminDashboard) ? 'admin-site-footer' : '' ?>" style="padding: 20px 0 15px;">
        <!-- CSS tinh chỉnh chiều ngang footer rộng đều và cân đối hơn -->
        <style>
            .footer-centered-container {
                width: 100%;
                max-width: 1360px; /* Tăng độ rộng tối đa để 2 khung dài ra thêm đều đặn */
                padding-right: 25px;
                padding-left: 25px;
                margin-right: auto;
                margin-left: auto;
            }
            .footer-card-box {
                background: rgba(0, 0, 0, 0.08);
                border: 1px solid rgba(255, 255, 255, 0.18);
                border-radius: 10px;
                padding: 1.1rem 1.4rem;
                height: 100%;
                box-shadow: 0 3px 10px rgba(0, 0, 0, 0.04);
                transition: border-color 0.2s ease;
            }
            .footer-card-box:hover {
                border-color: rgba(255, 255, 255, 0.35);
            }
            .footer-justify-text {
                text-align: justify;
            }
            .footer-map-frame {
                width: 100%;
                height: 200px;
                border: 0;
                border-radius: 8px;
                display: block;
            }
            @media (max-width: 576px) {
                .footer-map-frame { height: 170px; }
            }
        </style>

        <div class="footer-centered-container">
            <div class="row g-3 justify-content-center">
                <!-- Ô 1: Giới thiệu, mạng xã hội và Giờ mở cửa -->
                <div class="col-lg-6">
                    <div class="footer-card-box">
                        <h5 class="text-warning mb-2" data-machine-translate style="font-family: 'Noto Sans', 'Segoe UI', Arial, sans-serif; font-weight: 700; letter-spacing: 0.03em; font-size: 1.05rem;">
                            <?= $footerEscape($footerSettings['museum_name']) ?>
                        </h5>
                        <p class="small mb-2 footer-justify-text" data-machine-translate style="font-size: 0.85rem; white-space: pre-line;"><?= $footerEscape($footerSettings['description']) ?></p>
                        
                        <!-- Icon mạng xã hội -->
                        <div class="d-flex gap-2 mb-2">
                            <?php if ($facebookUrl !== null): ?>
                            <a href="<?= $footerEscape($facebookUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm rounded-circle" style="width:30px;height:30px;padding:0;line-height:28px;text-align:center" aria-label="Facebook">
                                <i class="fab fa-facebook-f fa-xs"></i>
                            </a>
                            <?php endif; ?>
                            <?php if ($youtubeUrl !== null): ?>
                            <a href="<?= $footerEscape($youtubeUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm rounded-circle" style="width:30px;height:30px;padding:0;line-height:28px;text-align:center" aria-label="YouTube">
                                <i class="fab fa-youtube fa-xs"></i>
                            </a>
                            <?php endif; ?>
                        </div>

                        <!-- Giờ mở cửa -->
                        <div class="border-top pt-2" style="border-color: rgba(255,255,255,0.15) !important;">
                            <h6 class="text-warning mb-1" style="font-size: 0.9rem;">Giờ mở cửa</h6>
                            <ul class="list-unstyled small <?= !empty($isAdminDashboard) ? 'footer-muted' : 'text-secondary' ?> mb-0" style="font-size: 0.82rem;">
                                <li class="mb-1">
                                    <i class="far fa-clock me-1 text-warning"></i><strong data-machine-translate><?= $footerEscape($footerSettings['opening_days']) ?></strong>
                                </li>
                                <li class="ps-3 text-nowrap">
                                    <span data-machine-translate><?= $footerEscape($footerSettings['opening_hours']) ?></span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Ô 2: Liên hệ -->
                <div class="col-lg-6">
                    <div class="footer-card-box">
                        <h6 class="text-warning mb-2" style="font-size: 1.05rem;">Liên hệ</h6>
                        <ul class="list-unstyled small <?= !empty($isAdminDashboard) ? 'footer-muted' : 'text-secondary' ?> mb-0" style="font-size: 0.85rem;">
                            <li class="mb-2 footer-justify-text"><i class="fas fa-map-marker-alt me-2 text-warning"></i><span data-machine-translate><?= $footerEscape($footerSettings['address']) ?></span></li>
                            <li class="mb-2"><i class="fas fa-phone me-2 text-warning"></i><?= $footerEscape($footerSettings['phone']) ?></li>
                            <li class="mb-2"><i class="fas fa-envelope me-2 text-warning"></i><?= $footerEscape($footerSettings['email']) ?></li>
                            <li class="mb-2"><i class="fas fa-globe me-2 text-warning"></i><a href="<?= $footerEscape($footerSettings['website']) ?>" target="_blank" class="text-white text-decoration-none"><?= $footerEscape($footerSettings['website']) ?></a></li>
                        </ul>
                    </div>
                </div>
            </div>

            <?php if ($mapUrl !== null): ?>
            <div class="row g-3 mt-2">
                <div class="col-12">
                    <div class="footer-card-box">
                        <h6 class="text-warning mb-2" style="font-size: 1.05rem;">Vị trí Google Maps</h6>
                        <iframe
                            class="footer-map-frame"
                            src="<?= $footerEscape($mapUrl) ?>"
                            title="Bản đồ vị trí Bảo tàng Văn hóa Dân tộc Khmer"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen>
                        </iframe>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Nút chỉnh sửa footer dành cho Admin -->
            <?php if (!empty($isAdminDashboard)): ?>
            <div class="row mt-2">
                <div class="col-12 text-end">
                    <a href="footer_settings.php" class="btn btn-gold btn-sm" style="font-size: 0.78rem; padding: 3px 8px;">
                        <i class="fas fa-pen-to-square me-1"></i>Chỉnh sửa footer
                    </a>
                </div>
            </div>
            <?php endif; ?>

            <div class="d-flex justify-content-between align-items-center mt-3 pt-2 border-top small" style="border-color: rgba(255,255,255,0.2) !important;">
                <span data-machine-translate><?= $footerEscape($footerSettings['copyright']) ?></span>
                <?php if (empty($isAdminDashboard)): ?>
                <a href="admin/login.php" class="text-decoration-none opacity-75" style="font-size:0.78rem;" aria-label="Đăng nhập quản trị">
                    <i class="fas fa-user-shield me-1"></i>Admin
                </a>
                <?php endif; ?>
            </div>
        </div>
    </footer>

    <?php if (empty($isAdminDashboard)): ?>
    <div id="machineTranslationNotice" class="alert alert-warning position-fixed bottom-0 end-0 m-3 shadow d-none"
         role="status" aria-live="polite" style="z-index: 1090; max-width: min(94vw, 420px);">
        Một số nội dung chưa dịch được. Vui lòng thử lại sau.
    </div>
    <div class="modal fade" id="artifactQrScannerModal" tabindex="-1" aria-labelledby="artifactQrScannerTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="artifactQrScannerTitle">Quét mã QR hiện vật</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body text-center">
                    <video id="artifact-qr-modal-video" class="w-100 rounded d-none mb-3" playsinline muted></video>
                    <canvas id="artifact-qr-modal-canvas" class="d-none"></canvas>
                    <p id="artifact-qr-modal-message" class="small text-muted mb-3" role="status" aria-live="polite">
                        Đang chuẩn bị camera...
                    </p>
                    <section id="artifact-qr-scanner-result" class="d-none text-start" aria-live="polite">
                        <div id="artifact-qr-scanner-result-content"></div>
                    </section>
                    <button id="artifact-qr-modal-start" class="btn btn-warning text-white" type="button">
                        <i class="fas fa-camera me-1"></i>Bắt đầu quét
                    </button>
                    <button id="artifact-qr-modal-stop" class="btn btn-outline-secondary d-none" type="button">
                        Dừng quét
                    </button>
                </div>
            </div>
        </div>
    </div>
    <style>
        #artifact-qr-scanner-result .container {
            max-width: 100%;
            margin-top: .75rem !important;
            margin-bottom: .75rem !important;
        }
        #artifact-qr-scanner-result .artifact-detail-modal-image {
            max-height: 40vh !important;
        }
    </style>

    <div class="modal fade" id="museumLocationModal" tabindex="-1" aria-labelledby="museumLocationTitle"
         aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="museumLocationTitle">Chỉ đường đến bảo tàng</h2>
                </div>
                <div class="modal-body">
                    <p>Cho phép sử dụng vị trí của bạn?</p>
                    <p class="small text-muted mb-3">
                        Vị trí chỉ được dùng tạm thời để tạo chỉ đường. Bảo tàng không lưu vị trí của bạn;
                        Google Maps chỉ nhận vị trí khi bạn chọn mở chỉ đường.
                    </p>
                    <p id="museumLocationStatus" class="small text-muted mb-2" role="status" aria-live="polite"></p>
                    <a id="museumDirectionsLink" class="btn btn-success d-none" target="_blank" rel="noopener noreferrer">
                        <i class="fas fa-map-marker-alt me-1"></i>Mở chỉ đường đến bảo tàng
                    </a>
                </div>
                <div class="modal-footer">
                    <button id="museumLocationLater" type="button" class="btn btn-outline-secondary">Để sau</button>
                    <button id="museumLocationAllow" type="button" class="btn btn-warning text-white">
                        Cho phép sử dụng vị trí
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php if (empty($isAdminDashboard)): ?>
        <?php include_once __DIR__ . '/artifact-image-zoom.php'; ?>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <?php if (empty($isAdminDashboard)): ?>
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
    <script>
    (() => {
        const modalElement = document.getElementById('artifactQrScannerModal');
        if (modalElement) {
            const modal = bootstrap.Modal.getOrCreateInstance(modalElement);
            const video = document.getElementById('artifact-qr-modal-video');
            const canvas = document.getElementById('artifact-qr-modal-canvas');
            const message = document.getElementById('artifact-qr-modal-message');
            const startButton = document.getElementById('artifact-qr-modal-start');
            const stopButton = document.getElementById('artifact-qr-modal-stop');
            const resultSection = document.getElementById('artifact-qr-scanner-result');
            const resultContent = document.getElementById('artifact-qr-scanner-result-content');
            let stream = null;
            let animationFrame = null;
            let modalIsOpen = false;
            let scanIsStarting = false;
            let isLoadingArtifact = false;
            let lastScannedQrKey = null;

            const stopScan = () => {
                if (animationFrame !== null) {
                    cancelAnimationFrame(animationFrame);
                    animationFrame = null;
                }
                if (stream) {
                    stream.getTracks().forEach(track => track.stop());
                    stream = null;
                }
                video.srcObject = null;
                video.classList.add('d-none');
                startButton.classList.remove('d-none');
                stopButton.classList.add('d-none');
            };

            const startScan = async () => {
                if (scanIsStarting || stream) return;
                if (!('BarcodeDetector' in window) && typeof window.jsQR !== 'function') {
                    message.textContent = 'Trình duyệt này chưa hỗ trợ quét QR bằng camera.';
                    return;
                }
                if (!window.isSecureContext || !navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                    message.textContent = 'Không thể mở camera. Hãy dùng kết nối HTTPS và cho phép quyền camera.';
                    return;
                }

                scanIsStarting = true;
                message.classList.remove('d-none');
                message.textContent = 'Đang mở camera...';
                try {
                    const cameraStream = await navigator.mediaDevices.getUserMedia({
                        video: { facingMode: 'environment' },
                        audio: false
                    });
                    if (!modalIsOpen) {
                        cameraStream.getTracks().forEach(track => track.stop());
                        return;
                    }
                    stream = cameraStream;
                    video.srcObject = stream;
                    await video.play();
                    video.classList.remove('d-none');
                    startButton.classList.add('d-none');
                    stopButton.classList.remove('d-none');
                    message.textContent = 'Hướng camera vào mã QR của hiện vật...';

                    const detector = 'BarcodeDetector' in window
                        ? new BarcodeDetector({ formats: ['qr_code'] })
                        : null;
                    const context = canvas.getContext('2d');
                    const scanFrame = async () => {
                        if (!stream) return;
                        if (video.readyState >= 2 && !isLoadingArtifact) {
                            canvas.width = video.videoWidth;
                            canvas.height = video.videoHeight;
                            context.drawImage(video, 0, 0);
                            try {
                                const codes = detector
                                    ? await detector.detect(canvas)
                                    : (() => {
                                        const imageData = context.getImageData(0, 0, canvas.width, canvas.height);
                                        const result = window.jsQR(imageData.data, imageData.width, imageData.height, {
                                            inversionAttempts: 'attemptBoth'
                                        });
                                        return result ? [{ rawValue: result.data }] : [];
                                    })();
                                if (codes.length > 0) {
                                    let targetUrl;
                                    try {
                                        targetUrl = new URL(codes[0].rawValue, window.location.href);
                                    } catch (error) {
                                        message.textContent = 'Mã QR này không dẫn đến hiện vật của bảo tàng.';
                                        animationFrame = requestAnimationFrame(scanFrame);
                                        return;
                                    }
                                    const artifactId = targetUrl.searchParams.get('id');
                                    const requestedLanguage = targetUrl.searchParams.get('lang');
                                    const scanLanguage = ['vi', 'en', 'km'].includes(requestedLanguage)
                                        ? requestedLanguage
                                        : 'vi';
                                    const scannedQrKey = artifactId + ':' + scanLanguage;
                                    if (targetUrl.origin === window.location.origin
                                        && targetUrl.pathname.endsWith('/artifact_detail.php')
                                        && artifactId
                                        && /^[1-9]\d*$/.test(artifactId)) {
                                        if (scannedQrKey !== lastScannedQrKey) {
                                            isLoadingArtifact = true;
                                            lastScannedQrKey = scannedQrKey;
                                            message.classList.remove('d-none');
                                            message.textContent = 'Đang tải thông tin hiện vật...';
                                            try {
                                                const languageSelector = document.querySelector('[data-site-language]');
                                                if (languageSelector && languageSelector.value !== scanLanguage) {
                                                    languageSelector.value = scanLanguage;
                                                    languageSelector.dispatchEvent(new Event('change', { bubbles: true }));
                                                }
                                                const detailUrl = new URL('artifact_detail.php', window.location.href);
                                                detailUrl.searchParams.set('id', artifactId);
                                                detailUrl.searchParams.set('lang', scanLanguage);
                                                const response = await fetch(detailUrl.href, {
                                                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                                                });
                                                if (!response.ok) {
                                                    throw new Error('Artifact detail request failed with HTTP ' + response.status);
                                                }
                                                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                                                const details = page.querySelector('#artifactDetailContent');
                                                if (!details) {
                                                    throw new Error('Artifact details were not found in the response');
                                                }
                                                if (!modalIsOpen) {
                                                    return;
                                                }
                                                resultContent.replaceChildren(
                                                    ...Array.from(details.childNodes, node => document.importNode(node, true))
                                                );
                                                resultSection.classList.remove('d-none');
                                                message.textContent = '';
                                                message.classList.add('d-none');
                                            } catch (error) {
                                                console.error('Could not load scanned artifact details:', error);
                                                lastScannedQrKey = null;
                                                message.classList.remove('d-none');
                                                message.textContent = 'Không thể tải thông tin hiện vật. Hãy thử quét lại.';
                                            } finally {
                                                isLoadingArtifact = false;
                                            }
                                        }
                                    } else {
                                        message.textContent = 'Mã QR này không dẫn đến hiện vật của bảo tàng.';
                                    }
                                }
                            } catch (error) {
                                message.textContent = 'Không thể đọc mã QR. Hãy giữ mã trong khung hình và thử lại.';
                            }
                        }
                        animationFrame = requestAnimationFrame(scanFrame);
                    };
                    scanFrame();
                } catch (error) {
                    stopScan();
                    message.textContent = 'Không thể mở camera. Hãy cho phép quyền truy cập camera và sử dụng HTTPS.';
                } finally {
                    scanIsStarting = false;
                }
            };

            startButton.addEventListener('click', startScan);
            stopButton.addEventListener('click', () => {
                stopScan();
                message.classList.remove('d-none');
                message.textContent = 'Đã dừng quét mã QR.';
            });
            modalElement.addEventListener('shown.bs.modal', () => {
                modalIsOpen = true;
                message.classList.remove('d-none');
                message.textContent = 'Nhấn nút bên dưới để mở camera và bắt đầu quét.';
            });
            modalElement.addEventListener('hidden.bs.modal', () => {
                modalIsOpen = false;
                stopScan();
                resultContent.replaceChildren();
                resultSection.classList.add('d-none');
                isLoadingArtifact = false;
                lastScannedQrKey = null;
                message.classList.remove('d-none');
                message.textContent = 'Nhấn nút bên dưới để bắt đầu quét.';
            });
        }

        const locationModalElement = document.getElementById('museumLocationModal');
        if (!locationModalElement) return;
        const locationModal = bootstrap.Modal.getOrCreateInstance(locationModalElement);
        const allowButton = document.getElementById('museumLocationAllow');
        const laterButton = document.getElementById('museumLocationLater');
        const status = document.getElementById('museumLocationStatus');
        const directionsLink = document.getElementById('museumDirectionsLink');
        const locationChoiceKey = 'museum-location-choice';
        const destination = <?= json_encode(
            $locationDestination,
            JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        ) ?>;
        let contentModalOpened = false;

        document.addEventListener('show.bs.modal', event => {
            if (event.target !== locationModalElement) {
                contentModalOpened = true;
            }
        });

        const showLocationPrompt = () => {
            if (contentModalOpened || document.querySelector('.modal.show:not(#museumLocationModal)')) {
                return;
            }
            locationModal.show();
        };

        try {
            if (!localStorage.getItem(locationChoiceKey)) {
                window.setTimeout(showLocationPrompt, 500);
            }
        } catch (error) {
            console.warn('Could not read location consent preference:', error);
            window.setTimeout(showLocationPrompt, 500);
        }

        laterButton.addEventListener('click', () => {
            try {
                localStorage.setItem(locationChoiceKey, 'later');
            } catch (error) {
                console.warn('Could not save location consent preference:', error);
            }
            locationModal.hide();
        });

        allowButton.addEventListener('click', () => {
            allowButton.disabled = true;
            status.textContent = 'Đang xác định vị trí của bạn...';
            try {
                localStorage.setItem(locationChoiceKey, 'allowed');
            } catch (error) {
                console.warn('Could not save location consent preference:', error);
            }

            if (!navigator.geolocation) {
                status.textContent = 'Trình duyệt không hỗ trợ xác định vị trí.';
                allowButton.disabled = false;
                return;
            }

            navigator.geolocation.getCurrentPosition(position => {
                const directions = new URL('https://www.google.com/maps/dir/');
                directions.searchParams.set('api', '1');
                directions.searchParams.set('destination', destination);
                directions.searchParams.set(
                    'origin',
                    position.coords.latitude + ',' + position.coords.longitude
                );
                directionsLink.href = directions.toString();
                directionsLink.classList.remove('d-none');
                status.textContent = 'Đã sẵn sàng tạo chỉ đường. Vị trí chưa được gửi đi cho đến khi bạn mở Google Maps.';
                allowButton.disabled = false;
            }, error => {
                status.textContent = error.code === error.PERMISSION_DENIED
                    ? 'Bạn chưa cho phép truy cập vị trí. Bạn vẫn có thể xem bản đồ bảo tàng ở cuối trang.'
                    : 'Không thể xác định vị trí. Hãy kiểm tra quyền vị trí và thử lại.';
                allowButton.disabled = false;
            }, { enableHighAccuracy: false, timeout: 10000, maximumAge: 60000 });
        });
    })();
    </script>
    <?php endif; ?>
    <?php if (empty($isAdminDashboard)): ?>
    <script src="includes/artifact-tiktok-share.js" defer></script>
    <?php endif; ?>
    <script src="<?= !empty($isAdminDashboard) ? '../includes/page-transition.js' : 'includes/page-transition.js' ?>?v=<?= (int) filemtime(__DIR__ . DIRECTORY_SEPARATOR . 'page-transition.js') ?>"
            data-icon-src="<?= !empty($isAdminDashboard) ? '../images/khmer-lotus.svg' : 'images/khmer-lotus.svg' ?>"
            data-label="Đang chuyển trang..." defer></script>
    <script src="<?= !empty($isAdminDashboard) ? '../includes/language.js' : 'includes/language.js' ?>?v=<?= (int) filemtime(__DIR__ . DIRECTORY_SEPARATOR . 'language.js') ?>" defer></script>
</body>
</html>