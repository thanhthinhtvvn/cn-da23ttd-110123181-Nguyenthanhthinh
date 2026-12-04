<?php
require_once 'config/db.php';
$page_title = 'Chụp ảnh check-in - Bảo tàng Khmer';
include 'includes/header.php';
?>
<style>
    .artifact-checkin-page {
        max-width: 860px;
        margin: 0 auto;
    }
    .checkin-heading {
        position: relative;
        overflow: hidden;
        padding: 2rem 1.5rem;
        border: 1px solid rgba(200, 150, 30, .32);
        border-radius: 1rem;
        background:
            radial-gradient(circle at 8% 12%, rgba(200,150,30,.2), transparent 28%),
            linear-gradient(135deg, #fffdf5, #f8edcc);
        text-align: center;
    }
    .checkin-heading::before,
    .checkin-heading::after {
        position: absolute;
        top: 50%;
        color: rgba(160, 112, 16, .2);
        font-size: 4rem;
        transform: translateY(-50%);
        content: "❋";
    }
    .checkin-heading::before { left: 1rem; }
    .checkin-heading::after { right: 1rem; }
    .checkin-heading-icon {
        display: grid;
        width: 3.5rem;
        height: 3.5rem;
        margin: 0 auto .8rem;
        place-items: center;
        border: 2px solid #c8961e;
        border-radius: 50%;
        background: #fff;
        color: #a07010;
        font-size: 1.35rem;
    }
    .checkin-card {
        border: 1px solid rgba(160, 112, 16, .2);
        border-radius: 1rem;
        background: #fff;
    }
    .frame-choice {
        display: flex;
        min-height: 100%;
        align-items: center;
        gap: .75rem;
        padding: .8rem;
        border: 2px solid #e8e1d2;
        border-radius: .8rem;
        background: #fff;
        color: #3b3426;
        text-align: left;
        transition: border-color .2s ease, box-shadow .2s ease, transform .2s ease;
    }
    .frame-choice:hover { transform: translateY(-2px); }
    .frame-choice.is-selected {
        border-color: #c8961e;
        box-shadow: 0 0 0 3px rgba(200, 150, 30, .15);
    }
    .frame-swatch {
        display: block;
        width: 2.25rem;
        height: 4.3rem;
        flex: 0 0 auto;
        overflow: hidden;
        border: 1px solid var(--frame-color);
        border-radius: .1rem;
        background: #fff;
    }
    .frame-swatch img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: contain;
    }
    .frame-swatch--lotus { --frame-color: #a07010; --frame-tint: #f9e9b9; }
    .frame-swatch--mask { --frame-color: #a92c24; --frame-tint: #f7d8c8; }
    .frame-swatch--mekong { --frame-color: #257a76; --frame-tint: #d7eee7; }
    .frame-swatch--night { --frame-color: #243d69; --frame-tint: #dce5f4; }
    .checkin-photobooth {
        position: relative;
        isolation: isolate;
        display: block;
        width: min(100%, 340px);
        aspect-ratio: 1 / 3;
        margin: 0 auto;
        overflow: hidden;
        padding: 0;
        border: 0;
        background-color: #f5f5f5;
        background-repeat: no-repeat;
        background-position: center;
        background-size: 100% 100%;
    }
    .checkin-photo-slots {
        position: absolute;
        inset: 0;
    }
    .checkin-photo-slot {
        position: absolute;
        display: block;
        left: 12.1667%;
        width: 75.6667%;
        height: 16.3333%;
        overflow: hidden;
        padding: 0;
        border: 0;
        border-radius: 0;
        background: transparent;
        color: transparent;
    }
    .checkin-photo-slot:focus-visible {
        outline: 2px dashed rgba(160, 112, 16, .7);
        outline-offset: -2px;
    }
    .checkin-photo-slot img,
    .checkin-photo-slot video {
        position: absolute;
        inset: 0;
        z-index: 1;
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .checkin-photo-slot video {
        z-index: 3;
        transform: scaleX(-1);
    }
    .checkin-photobooth[data-frame="lotus"] {
        background-image: url("images/photobooth/sen-vang.svg");
    }
    .checkin-photobooth[data-frame="mask"] {
        background-image: url("images/photobooth/mua-chan.svg");
    }
    .checkin-photobooth[data-frame="mekong"] {
        background-image: url("images/photobooth/mekong.svg");
    }
    .checkin-photobooth[data-frame="night"] {
        background-image: url("images/photobooth/dem-hoi.svg");
    }
    .checkin-photo-slot:nth-child(1) { top: 12.3889%; }
    .checkin-photo-slot:nth-child(2) { top: 30.6111%; }
    .checkin-photo-slot:nth-child(3) { top: 48.8333%; }
    .checkin-photo-slot:nth-child(4) { top: 67.0556%; }
    .checkin-result-image-frame {
        display: block;
        width: min(100%, 340px);
        margin: 0 auto;
    }
    .checkin-result {
        width: min(100%, 340px);
        margin: 0 auto;
    }
    .checkin-result img {
        display: block;
        width: 100%;
        border: 1px solid #e8e1d2;
        border-radius: .8rem;
    }
    #checkin-result-image.checkin-result-image-frame {
        max-width: 340px;
        border: 0;
        border-radius: 0;
    }
    @media (max-width: 576px) {
        .checkin-heading { padding: 1.5rem .85rem; }
        .checkin-heading::before { left: .25rem; }
        .checkin-heading::after { right: .25rem; }
        .frame-choice { padding: .55rem; font-size: .9rem; }
        .frame-swatch { width: 2rem; height: 3.8rem; }
        .checkin-photobooth { width: min(100%, 320px); }
        .checkin-result-image-frame { width: min(100%, 320px); }
    }
</style>
<main class="container my-4 my-md-5 artifact-checkin-page">
    <header class="checkin-heading mb-4">
        <div class="checkin-heading-icon" aria-hidden="true"><i class="fas fa-camera-retro"></i></div>
        <h1 class="h3 fw-bold mb-2">Chụp ảnh check-in</h1>
    </header>

    <section class="card checkin-card shadow-sm">
        <div class="card-body p-3 p-md-4">
            <section aria-labelledby="checkin-frame-title">
                <h2 id="checkin-frame-title" class="visually-hidden">Chọn khung ảnh Khmer</h2>
                <p class="small text-muted text-center mb-3">Chọn mẫu photobooth cho dải ảnh gồm 4 khoảnh khắc.</p>
                <div class="row g-2">
                    <div class="col-12 col-sm-6 col-lg-3">
                        <button class="frame-choice is-selected w-100" type="button" data-checkin-frame="lotus" aria-pressed="true">
                            <span class="frame-swatch frame-swatch--lotus" aria-hidden="true"><img src="images/photobooth/sen-vang.svg" alt=""></span>
                            <span><strong>Múa Chằn</strong></span>
                        </button>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <button class="frame-choice w-100" type="button" data-checkin-frame="mask" aria-pressed="false">
                            <span class="frame-swatch frame-swatch--mask" aria-hidden="true"><img src="images/photobooth/mua-chan.svg" alt=""></span>
                            <span><strong>Nghệ thuật Âm nhạc</strong></span>
                        </button>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <button class="frame-choice w-100" type="button" data-checkin-frame="mekong" aria-pressed="false">
                            <span class="frame-swatch frame-swatch--mekong" aria-hidden="true"><img src="images/photobooth/mekong.svg" alt=""></span>
                            <span><strong>Đua Ghe Ngo</strong></span>
                        </button>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <button class="frame-choice w-100" type="button" data-checkin-frame="night" aria-pressed="false">
                            <span class="frame-swatch frame-swatch--night" aria-hidden="true"><img src="images/photobooth/dem-hoi.svg" alt=""></span>
                            <span><strong>Múa Rom Vong</strong></span>
                        </button>
                    </div>
                </div>
            </section>

            <section id="checkin-stage" class="mt-4" aria-live="polite">
                <div class="text-center mb-3">
                    <h2 class="h5 fw-bold mb-1">Dải photobooth 4 ảnh</h2>
                    <p class="small text-muted mb-0">Ảnh chỉ được tạo trên thiết bị của bạn, không tải lên máy chủ.</p>
                </div>
                <div id="checkin-camera-frame" class="checkin-photobooth mb-3" data-frame="lotus">
                    <div class="checkin-photo-slots">
                        <button class="checkin-photo-slot is-current" type="button" data-checkin-slot="0"
                                aria-label="Ô ảnh 1, chọn để chụp hoặc thay ảnh" aria-pressed="true">
                            <img class="checkin-photo-slot-image d-none" alt="Ảnh photobooth 1">
                        </button>
                        <button class="checkin-photo-slot" type="button" data-checkin-slot="1"
                                aria-label="Ô ảnh 2, chọn để chụp hoặc thay ảnh" aria-pressed="false">
                            <img class="checkin-photo-slot-image d-none" alt="Ảnh photobooth 2">
                        </button>
                        <button class="checkin-photo-slot" type="button" data-checkin-slot="2"
                                aria-label="Ô ảnh 3, chọn để chụp hoặc thay ảnh" aria-pressed="false">
                            <img class="checkin-photo-slot-image d-none" alt="Ảnh photobooth 3">
                        </button>
                        <button class="checkin-photo-slot" type="button" data-checkin-slot="3"
                                aria-label="Ô ảnh 4, chọn để chụp hoặc thay ảnh" aria-pressed="false">
                            <img class="checkin-photo-slot-image d-none" alt="Ảnh photobooth 4">
                        </button>
                    </div>
                    <video id="checkin-camera-video" class="d-none" playsinline muted></video>
                </div>
                <p id="checkin-camera-message" class="small text-muted text-center" role="status" aria-live="polite">
                    Chạm vào ô muốn chụp, nhấn Chụp ảnh để mở camera. Cần đủ 4 ảnh để tạo dải photobooth.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <button id="checkin-capture" class="btn btn-danger" type="button">
                        <i class="fas fa-camera me-1"></i>Chụp ảnh 1/4
                    </button>
                    <label class="btn btn-outline-secondary mb-0" for="checkin-photo-file">
                        <i class="fas fa-image me-1"></i>Chọn ảnh (tối đa 4)
                    </label>
                    <input id="checkin-photo-file" class="visually-hidden" type="file" accept="image/*" multiple>
                </div>
                <div id="checkin-result" class="checkin-result mt-4 d-none">
                    <h3 class="h6 fw-bold text-center">Dải photobooth của bạn</h3>
                    <img id="checkin-result-image" class="checkin-result-image-frame" alt="Dải photobooth check-in gồm bốn ảnh">
                    <div class="d-flex flex-wrap justify-content-center gap-2 mt-3">
                        <a id="checkin-download" class="btn btn-warning text-white" download="photobooth-bao-tang-khmer.jpg">
                            <i class="fas fa-download me-1"></i>Tải ảnh về
                        </a>
                        <a id="checkin-download-pdf" class="btn btn-danger" download="photobooth-bao-tang-khmer.pdf">
                            <i class="fas fa-file-pdf me-1"></i>Tải PDF về máy
                        </a>
                        <button id="checkin-share" class="btn btn-outline-success" type="button">
                            <i class="fas fa-share-alt me-1"></i>Chia sẻ
                        </button>
                        <button id="checkin-edit-photo" class="btn btn-outline-primary" type="button"
                                aria-controls="checkin-edit-panel" aria-expanded="false">
                            <i class="fas fa-edit me-1"></i>Sửa 1 ảnh
                        </button>
                        <button id="checkin-retake" class="btn btn-outline-secondary" type="button">
                            <i class="fas fa-redo me-1"></i>Làm lại 4 ảnh
                        </button>
                    </div>
                    <div id="checkin-edit-panel" class="d-none mt-3 p-3 border rounded-3 bg-light">
                        <p class="small text-muted text-center mb-2">
                            Chọn ô cần sửa rồi chọn ảnh thay thế. Ba ô còn lại sẽ được giữ nguyên.
                        </p>
                        <div class="row g-2 align-items-end">
                            <div class="col-12 col-sm-5">
                                <label class="form-label small mb-1" for="checkin-edit-slot">Ô ảnh cần sửa</label>
                                <select id="checkin-edit-slot" class="form-select">
                                    <option value="0">Ô ảnh 1</option>
                                    <option value="1">Ô ảnh 2</option>
                                    <option value="2">Ô ảnh 3</option>
                                    <option value="3">Ô ảnh 4</option>
                                </select>
                            </div>
                            <div class="col-12 col-sm-7">
                                <label class="form-label small mb-1" for="checkin-edit-file">Ảnh thay thế</label>
                                <input id="checkin-edit-file" class="form-control" type="file" accept="image/*">
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <canvas id="checkin-output-canvas" class="d-none"></canvas>
        </div>
    </section>
</main>
<script>
(() => {
    const checkinVideo = document.getElementById('checkin-camera-video');
    const checkinFrame = document.getElementById('checkin-camera-frame');
    const checkinMessage = document.getElementById('checkin-camera-message');
    const checkinCapture = document.getElementById('checkin-capture');
    const photoFile = document.getElementById('checkin-photo-file');
    const result = document.getElementById('checkin-result');
    const resultImage = document.getElementById('checkin-result-image');
    const downloadLink = document.getElementById('checkin-download');
    const downloadPdfLink = document.getElementById('checkin-download-pdf');
    const editPhotoButton = document.getElementById('checkin-edit-photo');
    const editPhotoPanel = document.getElementById('checkin-edit-panel');
    const editPhotoSlot = document.getElementById('checkin-edit-slot');
    const editPhotoFile = document.getElementById('checkin-edit-file');
    const outputCanvas = document.getElementById('checkin-output-canvas');
    const photoSlots = Array.from(document.querySelectorAll('[data-checkin-slot]'));
    const slotImages = photoSlots.map(slot => slot.querySelector('.checkin-photo-slot-image'));
    const frameThemes = {
        lotus: { asset: 'images/photobooth/sen-vang.svg' },
        mask: { asset: 'images/photobooth/mua-chan.svg' },
        mekong: { asset: 'images/photobooth/mekong.svg' },
        night: { asset: 'images/photobooth/dem-hoi.svg' }
    };
    const photos = Array(photoSlots.length).fill(null);
    const photoObjectUrls = Array(photoSlots.length).fill('');
    const frameImages = new Map();
    let checkinStream = null;
    let selectedFrame = 'lotus';
    let activeSlotIndex = 0;
    let captureInProgress = false;
    let outputGeneration = 0;
    let outputImageUrl = '';
    let outputPdfUrl = '';

    const captureButtonLabel = () => {
        const label = photos[activeSlotIndex] ? 'Chụp lại ô' : 'Chụp ảnh';
        checkinCapture.innerHTML = '<i class="fas fa-camera me-1"></i>' + label + ' ' + (activeSlotIndex + 1) + '/4';
    };

    const invalidateGeneratedResult = () => {
        outputGeneration += 1;
        result.classList.add('d-none');
        resultImage.removeAttribute('src');
        downloadLink.removeAttribute('href');
        downloadPdfLink.removeAttribute('href');
        if (outputImageUrl) {
            URL.revokeObjectURL(outputImageUrl);
            outputImageUrl = '';
        }
        if (outputPdfUrl) {
            URL.revokeObjectURL(outputPdfUrl);
            outputPdfUrl = '';
        }
    };

    const renderPhotoSlots = () => {
        photoSlots.forEach((slot, index) => {
            const photo = photos[index];
            slot.classList.toggle('is-current', index === activeSlotIndex);
            slot.classList.toggle('has-photo', Boolean(photo));
            slot.setAttribute('aria-pressed', String(index === activeSlotIndex));
            slot.setAttribute(
                'aria-label',
                    'Ô ảnh ' + (index + 1) + (photo ? ', đã có ảnh, chạm để chọn ô cần sửa' : ', chạm để chọn ô')
            );
            if (photo) {
                slotImages[index].src = photo.src;
                slotImages[index].classList.remove('d-none');
            } else {
                slotImages[index].removeAttribute('src');
                slotImages[index].classList.add('d-none');
            }
        });
        captureButtonLabel();
    };

    const setPhoto = (index, image, objectUrl) => {
        invalidateGeneratedResult();
        if (photoObjectUrls[index]) URL.revokeObjectURL(photoObjectUrls[index]);
        photos[index] = image;
        photoObjectUrls[index] = objectUrl || '';
    };

    const stopCheckinCamera = () => {
        if (checkinStream) {
            checkinStream.getTracks().forEach(track => track.stop());
            checkinStream = null;
        }
        checkinVideo.srcObject = null;
        checkinVideo.classList.add('d-none');
    };

    const startCheckinCamera = async () => {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            checkinMessage.textContent = 'Thiết bị chưa hỗ trợ camera. Bạn có thể chọn ảnh có sẵn để điền vào các ô.';
            return;
        }
        try {
            checkinStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'user' } },
                audio: false
            });
            checkinVideo.srcObject = checkinStream;
            await checkinVideo.play();
            photoSlots[activeSlotIndex].appendChild(checkinVideo);
            checkinVideo.classList.remove('d-none');
            captureButtonLabel();
            checkinMessage.textContent = 'Camera đã mở ở ô ' + (activeSlotIndex + 1) + '. Nhấn Chụp ảnh lần nữa để chụp.';
        } catch (error) {
            stopCheckinCamera();
            console.error('Could not open check-in camera:', error);
            checkinMessage.textContent = 'Không thể mở camera. Hãy cho phép quyền camera hoặc chọn ảnh có sẵn.';
        }
    };

    document.querySelectorAll('[data-checkin-frame]').forEach(button => {
        button.addEventListener('click', async () => {
            selectedFrame = button.dataset.checkinFrame;
            document.querySelectorAll('[data-checkin-frame]').forEach(option => {
                const selected = option === button;
                option.classList.toggle('is-selected', selected);
                option.setAttribute('aria-pressed', String(selected));
            });
            checkinFrame.dataset.frame = selectedFrame;
            invalidateGeneratedResult();
            if (photos.every(Boolean)) {
                checkinMessage.textContent = 'Đang cập nhật dải ảnh theo khung mới...';
                await savePhotobooth();
            }
        });
    });

    const loadImageFromDataUrl = dataUrl => new Promise((resolve, reject) => {
        const image = new Image();
        image.addEventListener('load', () => resolve(image), { once: true });
        image.addEventListener('error', () => reject(new Error('Could not process the captured image.')), { once: true });
        image.src = dataUrl;
    });

    const loadFrameImage = source => {
        if (frameImages.has(source)) return Promise.resolve(frameImages.get(source));
        return new Promise((resolve, reject) => {
            const image = new Image();
            image.addEventListener('load', () => {
                frameImages.set(source, image);
                resolve(image);
            }, { once: true });
            image.addEventListener('error', () => reject(new Error('Could not load the selected photobooth frame.')), { once: true });
            image.src = source;
        });
    };

    const drawImageCover = (context, image, x, y, width, height) => {
        const sourceWidth = image.naturalWidth || image.videoWidth;
        const sourceHeight = image.naturalHeight || image.videoHeight;
        if (!sourceWidth || !sourceHeight) throw new Error('A selected image is not ready.');
        const scale = Math.max(width / sourceWidth, height / sourceHeight);
        const cropWidth = width / scale;
        const cropHeight = height / scale;
        const cropX = (sourceWidth - cropWidth) / 2;
        const cropY = (sourceHeight - cropHeight) / 2;
        context.drawImage(image, cropX, cropY, cropWidth, cropHeight, x, y, width, height);
    };

    const createPdfFromJpeg = async jpegBlob => {
        const jpegBytes = new Uint8Array(await jpegBlob.arrayBuffer());
        const encoder = new TextEncoder();
        const chunks = [];
        let length = 0;
        const append = value => {
            const bytes = typeof value === 'string' ? encoder.encode(value) : value;
            chunks.push(bytes);
            length += bytes.length;
        };
        const offsets = [0];
        const addObject = (number, parts) => {
            offsets[number] = length;
            append(number + ' 0 obj\n');
            parts.forEach(append);
            append('\nendobj\n');
        };

        append('%PDF-1.4\n%Photobooth\n');
        addObject(1, ['<< /Type /Catalog /Pages 2 0 R >>']);
        addObject(2, ['<< /Type /Pages /Kids [3 0 R] /Count 1 >>']);
        addObject(3, [
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 144 432] ',
            '/Resources << /XObject << /Im0 4 0 R >> >> /Contents 5 0 R >>'
        ]);
        addObject(4, [
            '<< /Type /XObject /Subtype /Image /Width 1080 /Height 3240 ',
            '/ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode ',
            '/Length ' + jpegBytes.length + ' >>\nstream\n',
            jpegBytes,
            '\nendstream'
        ]);
        const content = 'q\n144 0 0 432 0 0 cm\n/Im0 Do\nQ';
        addObject(5, [
            '<< /Length ' + content.length + ' >>\nstream\n',
            content,
            '\nendstream'
        ]);

        const xrefOffset = length;
        append('xref\n0 ' + offsets.length + '\n0000000000 65535 f \n');
        for (let index = 1; index < offsets.length; index += 1) {
            append(String(offsets[index]).padStart(10, '0') + ' 00000 n \n');
        }
        append(
            'trailer\n<< /Size ' + offsets.length + ' /Root 1 0 R >>\n' +
            'startxref\n' + xrefOffset + '\n%%EOF\n'
        );
        return new Blob(chunks, { type: 'application/pdf' });
    };

    const drawPhotobooth = async () => {
        const width = 1080;
        const height = 3240;
        outputCanvas.width = width;
        outputCanvas.height = height;
        const context = outputCanvas.getContext('2d');
        if (!context) throw new Error('Could not create the photobooth canvas.');
        const theme = frameThemes[selectedFrame] || frameThemes.lotus;
        const frameImage = await loadFrameImage(theme.asset);
        context.drawImage(frameImage, 0, 0, width, height);
        const scale = width / 600;
        photos.forEach((photo, index) => {
            drawImageCover(
                context,
                photo,
                73 * scale,
                (223 + index * 328) * scale,
                454 * scale,
                294 * scale
            );
        });
    };

    const savePhotobooth = async () => {
        if (photos.some(photo => !photo)) {
            checkinMessage.textContent = 'Cần có đủ 4 ảnh trước khi tạo dải photobooth.';
            return;
        }
        const generation = ++outputGeneration;
        try {
            await drawPhotobooth();
            const blob = await new Promise(resolve => outputCanvas.toBlob(resolve, 'image/jpeg', 0.92));
            if (!blob) throw new Error('Could not create the photobooth image.');
            const pdfBlob = await createPdfFromJpeg(blob);
            if (generation !== outputGeneration) return;
            if (outputImageUrl) URL.revokeObjectURL(outputImageUrl);
            if (outputPdfUrl) URL.revokeObjectURL(outputPdfUrl);
            outputImageUrl = URL.createObjectURL(blob);
            outputPdfUrl = URL.createObjectURL(pdfBlob);
            resultImage.src = outputImageUrl;
            downloadLink.href = outputImageUrl;
            downloadPdfLink.href = outputPdfUrl;
            result.classList.remove('d-none');
            checkinMessage.textContent = 'Đã tạo dải photobooth 4 ảnh. Ảnh được giữ trên thiết bị của bạn.';
        } catch (error) {
            if (generation !== outputGeneration) return;
            console.error('Could not create the photobooth image:', error);
            checkinMessage.textContent = 'Không thể tạo dải ảnh. Hãy kiểm tra ảnh đã chọn rồi thử lại.';
        }
    };

    const createPhotoFromCamera = async () => {
        if (!checkinStream || checkinVideo.readyState < 2) {
            checkinMessage.textContent = 'Camera chưa sẵn sàng. Hãy đợi một chút rồi thử lại.';
            return;
        }
        if (captureInProgress) return;
        captureInProgress = true;
        checkinCapture.disabled = true;
        try {
            const captureCanvas = document.createElement('canvas');
            captureCanvas.width = checkinVideo.videoWidth;
            captureCanvas.height = checkinVideo.videoHeight;
            const context = captureCanvas.getContext('2d');
            if (!context || !captureCanvas.width || !captureCanvas.height) {
                throw new Error('The camera image is not ready.');
            }
            context.translate(captureCanvas.width, 0);
            context.scale(-1, 1);
            context.drawImage(checkinVideo, 0, 0, captureCanvas.width, captureCanvas.height);
            const photo = await loadImageFromDataUrl(captureCanvas.toDataURL('image/jpeg', 0.92));
            const capturedIndex = activeSlotIndex;
            setPhoto(capturedIndex, photo, '');
            const nextEmptyIndex = photos.findIndex(item => !item);
            if (nextEmptyIndex === -1) {
                renderPhotoSlots();
                stopCheckinCamera();
                checkinMessage.textContent = 'Đã đủ 4 ảnh. Đang tạo dải photobooth...';
                await savePhotobooth();
                return;
            }
            activeSlotIndex = nextEmptyIndex;
            renderPhotoSlots();
            photoSlots[activeSlotIndex].appendChild(checkinVideo);
            checkinMessage.textContent = 'Đã chụp ' + photos.filter(Boolean).length + '/4 ảnh. Đang đến ô ' + (activeSlotIndex + 1) + '.';
        } catch (error) {
            console.error('Could not capture a photobooth photo:', error);
            checkinMessage.textContent = 'Không thể chụp ảnh lúc này. Hãy thử lại hoặc chọn ảnh có sẵn.';
        } finally {
            captureInProgress = false;
            checkinCapture.disabled = false;
        }
    };

    const loadPhotoFile = file => new Promise((resolve, reject) => {
        const url = URL.createObjectURL(file);
        const image = new Image();
        image.addEventListener('load', () => resolve({ image, url }), { once: true });
        image.addEventListener('error', () => {
            URL.revokeObjectURL(url);
            reject(new Error('Could not open the selected image.'));
        }, { once: true });
        image.src = url;
    });

    photoSlots.forEach((slot, index) => {
        slot.addEventListener('click', () => {
            activeSlotIndex = index;
            editPhotoSlot.value = String(index);
            renderPhotoSlots();
            if (checkinStream) {
                slot.appendChild(checkinVideo);
                checkinMessage.textContent = photos[index]
                    ? 'Ô ' + (index + 1) + ' đang có ảnh. Nhấn Chụp ảnh để thay ảnh này.'
                    : 'Camera đang xem ô ' + (index + 1) + '. Nhấn Chụp ảnh để lưu khoảnh khắc này.';
            } else {
                checkinMessage.textContent = photos[index]
                    ? 'Đã chọn ô ' + (index + 1) + '. Nhấn Chụp ảnh để mở camera chụp lại hoặc chọn ảnh thay thế.'
                    : 'Đã chọn ô ' + (index + 1) + '. Nhấn Chụp ảnh để mở camera hoặc chọn ảnh cho ô này.';
            }
        });
    });

    editPhotoButton.addEventListener('click', () => {
        const shouldOpen = editPhotoPanel.classList.contains('d-none');
        editPhotoPanel.classList.toggle('d-none', !shouldOpen);
        editPhotoButton.setAttribute('aria-expanded', String(shouldOpen));
        if (shouldOpen) {
            editPhotoSlot.value = String(activeSlotIndex);
            editPhotoSlot.focus();
        }
    });

    editPhotoSlot.addEventListener('change', () => {
        activeSlotIndex = Number(editPhotoSlot.value);
        renderPhotoSlots();
    });

    editPhotoFile.addEventListener('change', async () => {
        const file = editPhotoFile.files && editPhotoFile.files[0];
        editPhotoFile.value = '';
        if (!file) return;
        if (!file.type.startsWith('image/')) {
            checkinMessage.textContent = 'Hãy chọn một tệp ảnh hợp lệ để thay thế.';
            return;
        }

        stopCheckinCamera();
        const targetIndex = Number(editPhotoSlot.value);
        try {
            const { image, url } = await loadPhotoFile(file);
            setPhoto(targetIndex, image, url);
            activeSlotIndex = targetIndex;
            renderPhotoSlots();
            checkinMessage.textContent = 'Đang cập nhật ảnh ở ô ' + (targetIndex + 1) + '...';
            await savePhotobooth();
            if (outputImageUrl) {
                checkinMessage.textContent = 'Đã thay ảnh ô ' + (targetIndex + 1) + '. Dải photobooth đã được cập nhật.';
            }
        } catch (error) {
            console.error('Could not replace a photobooth image:', error);
            checkinMessage.textContent = 'Không thể thay ảnh. Hãy chọn một tệp ảnh khác rồi thử lại.';
        }
    });

    checkinCapture.addEventListener('click', async () => {
        if (!checkinStream) {
            if (captureInProgress) return;
            captureInProgress = true;
            checkinCapture.disabled = true;
            try {
                await startCheckinCamera();
            } finally {
                captureInProgress = false;
                checkinCapture.disabled = false;
            }
            return;
        }
        await createPhotoFromCamera();
    });

    photoFile.addEventListener('change', async () => {
        const files = Array.from(photoFile.files || []);
        photoFile.value = '';
        if (files.length === 0) return;
        if (files.length > photoSlots.length || files.some(file => !file.type.startsWith('image/'))) {
            checkinMessage.textContent = 'Chọn tối đa 4 tệp ảnh hợp lệ.';
            return;
        }
        if (checkinStream) {
            stopCheckinCamera();
        }

        const targetIndexes = Array.from(
            { length: files.length },
            (_, offset) => (activeSlotIndex + offset) % photoSlots.length
        );
        const loadedPhotos = [];
        try {
            for (const file of files) {
                loadedPhotos.push(await loadPhotoFile(file));
            }
        } catch (error) {
            loadedPhotos.forEach(({ url }) => URL.revokeObjectURL(url));
            console.error('Could not load selected photobooth images:', error);
            checkinMessage.textContent = 'Không thể mở một trong các ảnh đã chọn. Hãy chọn lại ảnh khác.';
            return;
        }

        loadedPhotos.forEach(({ image, url }, index) => setPhoto(targetIndexes[index], image, url));
        const nextEmptyIndex = photos.findIndex(photo => !photo);
        activeSlotIndex = nextEmptyIndex === -1
            ? targetIndexes[targetIndexes.length - 1]
            : nextEmptyIndex;
        renderPhotoSlots();
        const photoCount = photos.filter(Boolean).length;
        if (photoCount === photoSlots.length) {
            checkinMessage.textContent = 'Đã chọn đủ 4 ảnh. Đang tạo dải photobooth...';
            await savePhotobooth();
        } else {
            checkinMessage.textContent = 'Đã có ' + photoCount + '/4 ảnh. Chọn thêm ảnh hoặc nhấn Chụp ảnh để mở camera.';
        }
    });

    document.getElementById('checkin-retake').addEventListener('click', () => {
        stopCheckinCamera();
        editPhotoPanel.classList.add('d-none');
        editPhotoButton.setAttribute('aria-expanded', 'false');
        photos.forEach((photo, index) => {
            if (photoObjectUrls[index]) URL.revokeObjectURL(photoObjectUrls[index]);
            photoObjectUrls[index] = '';
            photos[index] = null;
        });
        activeSlotIndex = 0;
        renderPhotoSlots();
        invalidateGeneratedResult();
        checkinMessage.textContent = 'Chạm vào ô muốn chụp, nhấn Chụp ảnh để mở camera. Cần đủ 4 ảnh để tạo dải photobooth.';
    });

    document.getElementById('checkin-share').addEventListener('click', async event => {
        if (!outputImageUrl) return;
        try {
            const response = await fetch(outputImageUrl);
            const file = new File([await response.blob()], 'photobooth-bao-tang-khmer.jpg', { type: 'image/jpeg' });
            if (navigator.share && navigator.canShare && navigator.canShare({ files: [file] })) {
                await navigator.share({ files: [file], title: 'Photobooth Bảo tàng Khmer' });
            } else {
                downloadLink.click();
                checkinMessage.textContent = 'Thiết bị chưa hỗ trợ chia sẻ ảnh trực tiếp. Ảnh đã được tải về.';
            }
        } catch (error) {
            if (error.name !== 'AbortError') {
                console.error('Could not share check-in photo:', error);
                checkinMessage.textContent = 'Không thể chia sẻ ảnh lúc này. Bạn vẫn có thể tải ảnh về.';
            }
        }
    });

    window.addEventListener('pagehide', () => {
        stopCheckinCamera();
        photoObjectUrls.forEach(url => {
            if (url) URL.revokeObjectURL(url);
        });
        if (outputImageUrl) URL.revokeObjectURL(outputImageUrl);
        if (outputPdfUrl) URL.revokeObjectURL(outputPdfUrl);
    });
})();
</script>
<?php include 'includes/footer.php'; ?>
