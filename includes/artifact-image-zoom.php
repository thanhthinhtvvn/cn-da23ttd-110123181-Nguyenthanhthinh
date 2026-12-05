<div class="artifact-image-zoom-viewer" id="artifactImageZoomViewer" role="dialog" aria-modal="true" aria-hidden="true" aria-label="Phóng to ảnh hiện vật" data-machine-translate-attribute="aria-label">
    <button type="button" class="artifact-image-zoom-close" data-artifact-image-zoom-close aria-label="Đóng" data-machine-translate-attribute="aria-label">
        <i class="fas fa-times" aria-hidden="true"></i>
    </button>
    <div class="artifact-image-zoom-content">
        <img id="artifactImageZoomViewerImage" src="" alt="">
        <p class="artifact-image-zoom-caption" id="artifactImageZoomCaption"></p>
        <p class="artifact-image-zoom-help" data-machine-translate>
            Kéo trái/phải để xoay ảnh, kéo lên/xuống để nghiêng và di chuyển ảnh nhẹ
        </p>
    </div>
    <div class="artifact-image-zoom-controls" role="group" aria-label="Điều khiển kích thước ảnh"
         data-machine-translate-attribute="aria-label">
        <button type="button" data-artifact-image-zoom-out aria-label="Thu nhỏ ảnh"
                data-machine-translate-attribute="aria-label">
            <i class="fas fa-minus" aria-hidden="true"></i>
        </button>
        <span id="artifactImageZoomLevel" aria-live="polite">100%</span>
        <button type="button" data-artifact-image-zoom-in aria-label="Phóng to ảnh"
                data-machine-translate-attribute="aria-label">
            <i class="fas fa-plus" aria-hidden="true"></i>
        </button>
        <button type="button" data-artifact-image-zoom-reset aria-label="Kích thước gốc"
                data-machine-translate-attribute="aria-label">
            <i class="fas fa-rotate-left" aria-hidden="true"></i>
        </button>
    </div>
</div>
<style>
    .artifact-detail-image-zoom {
        position: relative;
        display: block;
        width: 100%;
        padding: 0;
        overflow: hidden;
        border: 0;
        background: transparent;
        cursor: zoom-in;
    }
    .artifact-detail-image-zoom img {
        display: block;
        transition: filter .2s ease;
    }
    .artifact-detail-image-zoom:hover img,
    .artifact-detail-image-zoom:focus-visible img {
        filter: brightness(1.06);
    }
    .artifact-image-zoom-hint {
        position: absolute;
        right: .75rem;
        bottom: .75rem;
        display: grid;
        width: 2.5rem;
        height: 2.5rem;
        place-items: center;
        border: 1px solid rgba(255,255,255,.75);
        border-radius: 50%;
        background: rgba(25,22,17,.75);
        color: #fff;
        pointer-events: none;
    }
    .artifact-image-zoom-viewer {
        position: fixed;
        z-index: 2000;
        inset: 0;
        display: none;
        align-items: center;
        justify-content: center;
        overflow: auto;
        padding: 3.5rem 1rem 5rem;
        background: rgba(10,9,7,.94);
    }
    .artifact-image-zoom-viewer.is-open {
        display: flex;
    }
    .artifact-image-zoom-content {
        display: flex;
        min-width: 0;
        flex-direction: column;
        align-items: center;
        gap: .75rem;
        perspective: 1100px;
        transform: translateY(var(--artifact-photo-offset-y, 0px));
        transition: transform .12s ease;
    }
    .artifact-image-zoom-content.is-dragging {
        transition: none;
    }
    .artifact-image-zoom-content img {
        display: block;
        width: auto;
        height: auto;
        max-width: min(94vw, 1600px);
        max-height: 72vh;
        object-fit: contain;
        transform: perspective(1100px) rotateX(var(--artifact-photo-tilt-x, 0deg)) rotateY(var(--artifact-photo-rotation-y, 0deg));
        transform-origin: center;
        transform-style: preserve-3d;
        backface-visibility: visible;
        cursor: grab;
        touch-action: none;
        transition: width .18s ease, height .18s ease, transform .12s ease;
    }
    .artifact-image-zoom-content img.is-dragging {
        cursor: grabbing;
        transition: none;
    }
    .artifact-image-zoom-content img.is-opening {
        animation: artifact-photo-flip-in .58s cubic-bezier(.2,.8,.2,1) both;
    }
    @keyframes artifact-photo-flip-in {
        0% {
            opacity: .35;
            transform: perspective(1100px) rotateY(-92deg) scale(.88);
        }
        62% {
            opacity: 1;
            transform: perspective(1100px) rotateY(12deg) scale(1.02);
        }
        100% {
            transform: perspective(1100px) rotateX(var(--artifact-photo-tilt-x, 0deg)) rotateY(var(--artifact-photo-rotation-y, 0deg));
        }
    }
    .artifact-image-zoom-controls {
        position: fixed;
        z-index: 10;
        bottom: .75rem;
        left: 50%;
        display: flex;
        align-items: center;
        gap: .4rem;
        padding: .3rem .45rem;
        border: 1px solid rgba(255,255,255,.35);
        border-radius: 999px;
        background: rgba(255,255,255,.1);
        color: #fff;
        pointer-events: auto;
        transform: translateX(-50%);
    }
    .artifact-image-zoom-controls button {
        display: grid;
        width: 2.25rem;
        height: 2.25rem;
        place-items: center;
        border: 1px solid rgba(255,255,255,.55);
        border-radius: 50%;
        background: rgba(255,255,255,.12);
        color: #fff;
    }
    .artifact-image-zoom-controls button:disabled {
        opacity: .45;
        cursor: not-allowed;
    }
    .artifact-image-zoom-controls span {
        min-width: 3.25rem;
        font-size: .9rem;
        font-weight: 700;
        text-align: center;
    }
    .artifact-image-zoom-close {
        position: fixed;
        z-index: 1;
        top: .75rem;
        right: .75rem;
        display: grid;
        width: 2.75rem;
        height: 2.75rem;
        place-items: center;
        border: 1px solid rgba(255,255,255,.65);
        border-radius: 50%;
        background: rgba(255,255,255,.12);
        color: #fff;
        font-size: 1.25rem;
    }
    .artifact-image-zoom-caption {
        margin: 0;
        color: #fff;
        font-weight: 700;
        text-align: center;
    }
    .artifact-image-zoom-help {
        max-width: 42rem;
        margin: 0;
        color: rgba(255,255,255,.82);
        font-size: .9rem;
        font-weight: 600;
        text-align: center;
    }
    @media (prefers-reduced-motion: reduce) {
        .artifact-detail-image-zoom img,
        .artifact-image-zoom-content,
        .artifact-image-zoom-content img:not(.is-opening) {
            transition: none;
        }
        .artifact-image-zoom-content img.is-opening { animation-duration: .01ms; }
    }
</style>
<script>
(() => {
    const viewer = document.getElementById('artifactImageZoomViewer');
    const viewerImage = document.getElementById('artifactImageZoomViewerImage');
    const viewerContent = viewer?.querySelector('.artifact-image-zoom-content');
    const caption = document.getElementById('artifactImageZoomCaption');
    const zoomLevel = document.getElementById('artifactImageZoomLevel');
    if (!viewer || !viewerImage || !viewerContent || !caption || !zoomLevel) return;

    let activeTrigger = null;
    let activeDrag = null;
    let suppressImageClick = false;
    let zoomScale = 1;
    let baseImageWidth = 0;
    let baseImageHeight = 0;
    let imageOffsetY = 0;
    const minZoom = .5;
    const maxZoom = 3;
    const zoomStep = .25;

    const updateZoomControls = () => {
        zoomLevel.textContent = Math.round(zoomScale * 100) + '%';
        viewer.querySelector('[data-artifact-image-zoom-out]').disabled = zoomScale <= minZoom;
        viewer.querySelector('[data-artifact-image-zoom-in]').disabled = zoomScale >= maxZoom;
    };

    const setZoom = value => {
        zoomScale = Math.max(minZoom, Math.min(maxZoom, value));
        if (baseImageWidth && baseImageHeight) {
            viewerImage.style.width = Math.round(baseImageWidth * zoomScale) + 'px';
            viewerImage.style.height = Math.round(baseImageHeight * zoomScale) + 'px';
            viewerImage.style.maxWidth = 'none';
            viewerImage.style.maxHeight = 'none';
        }
        updateZoomControls();
    };

    const fitImageToViewer = () => {
        if (!viewerImage.naturalWidth || !viewerImage.naturalHeight) return;
        const fitScale = Math.min(
            1,
            Math.min(window.innerWidth * .94, 1600) / viewerImage.naturalWidth,
            window.innerHeight * .72 / viewerImage.naturalHeight
        );
        baseImageWidth = viewerImage.naturalWidth * fitScale;
        baseImageHeight = viewerImage.naturalHeight * fitScale;
        setZoom(zoomScale);
    };

    const closeViewer = () => {
        if (!viewer.classList.contains('is-open')) return;
        viewer.classList.remove('is-open');
        viewer.setAttribute('aria-hidden', 'true');
        viewerImage.classList.remove('is-opening', 'is-dragging');
        viewerImage.style.removeProperty('--artifact-photo-rotation-y');
        viewerImage.style.removeProperty('--artifact-photo-tilt-x');
        viewerContent.style.removeProperty('--artifact-photo-offset-y');
        viewerContent.classList.remove('is-dragging');
        setZoom(1);
        baseImageWidth = 0;
        baseImageHeight = 0;
        imageOffsetY = 0;
        viewerImage.style.removeProperty('width');
        viewerImage.style.removeProperty('height');
        viewerImage.style.removeProperty('max-width');
        viewerImage.style.removeProperty('max-height');
        viewerImage.removeAttribute('src');
        viewerImage.alt = '';
        caption.textContent = '';
        activeDrag = null;
        if (activeTrigger && activeTrigger.isConnected) activeTrigger.focus();
        activeTrigger = null;
    };

    const finishImageOpening = () => {
        viewerImage.classList.remove('is-opening');
    };

    viewerImage.addEventListener('load', fitImageToViewer);
    window.addEventListener('resize', () => {
        if (viewer.classList.contains('is-open')) fitImageToViewer();
    });

    viewerImage.addEventListener('pointerdown', event => {
        if (!viewer.classList.contains('is-open') || (event.pointerType === 'mouse' && event.button !== 0)) return;
        activeDrag = {
            pointerId: event.pointerId,
            startX: event.clientX,
            startY: event.clientY,
            startYaw: parseFloat(viewerImage.style.getPropertyValue('--artifact-photo-rotation-y')) || 0,
            startPitch: parseFloat(viewerImage.style.getPropertyValue('--artifact-photo-tilt-x')) || 0,
            startOffsetY: imageOffsetY,
            moved: false
        };
        viewerImage.setPointerCapture(event.pointerId);
        viewerImage.classList.add('is-dragging');
        viewerContent.classList.add('is-dragging');
        event.preventDefault();
    });

    viewerImage.addEventListener('pointermove', event => {
        if (!activeDrag || activeDrag.pointerId !== event.pointerId) return;
        const deltaX = event.clientX - activeDrag.startX;
        const deltaY = event.clientY - activeDrag.startY;
        if (Math.abs(deltaX) + Math.abs(deltaY) > 4) activeDrag.moved = true;
        const rotationY = Math.max(-60, Math.min(60, activeDrag.startYaw + deltaX * .55));
        const tiltX = Math.max(-18, Math.min(18, activeDrag.startPitch - deltaY * .22));
        const maxOffsetY = Math.min(90, baseImageHeight * zoomScale * .18);
        imageOffsetY = Math.max(-maxOffsetY, Math.min(maxOffsetY, activeDrag.startOffsetY + deltaY * .55));
        viewerImage.style.setProperty('--artifact-photo-rotation-y', rotationY + 'deg');
        viewerImage.style.setProperty('--artifact-photo-tilt-x', tiltX + 'deg');
        viewerContent.style.setProperty('--artifact-photo-offset-y', imageOffsetY + 'px');
        event.preventDefault();
    });

    const finishImageDrag = event => {
        if (!activeDrag || activeDrag.pointerId !== event.pointerId) return;
        suppressImageClick = activeDrag.moved;
        activeDrag = null;
        viewerImage.classList.remove('is-dragging');
        viewerContent.classList.remove('is-dragging');
    };
    viewerImage.addEventListener('pointerup', finishImageDrag);
    viewerImage.addEventListener('pointercancel', finishImageDrag);
    viewerImage.addEventListener('wheel', event => {
        if (!viewer.classList.contains('is-open')) return;
        event.preventDefault();
        setZoom(zoomScale + (event.deltaY < 0 ? zoomStep : -zoomStep));
    }, { passive: false });

    document.addEventListener('click', event => {
        const suppressDraggedImageClick = event.target === viewerImage && suppressImageClick;
        suppressImageClick = false;
        const zoomControl = event.target.closest(
            '[data-artifact-image-zoom-in], [data-artifact-image-zoom-out], [data-artifact-image-zoom-reset]'
        );
        if (zoomControl && viewer.contains(zoomControl)) {
            if (zoomControl.matches('[data-artifact-image-zoom-in]')) setZoom(zoomScale + zoomStep);
            if (zoomControl.matches('[data-artifact-image-zoom-out]')) setZoom(zoomScale - zoomStep);
            if (zoomControl.matches('[data-artifact-image-zoom-reset]')) setZoom(1);
            return;
        }

        const trigger = event.target.closest('[data-artifact-image-zoom]');
        if (trigger) {
            event.preventDefault();
            const sourceModal = trigger.closest('.modal.show');
            activeTrigger = trigger;
            viewerImage.src = trigger.dataset.imageSource;
            const artifactTitle = trigger.closest('#artifactDetailContent')
                ?.querySelector('h2')
                ?.textContent
                .trim();
            viewerImage.alt = trigger.querySelector('img')?.alt || artifactTitle || trigger.dataset.imageAlt || '';
            caption.textContent = viewerImage.alt;
            viewerImage.style.setProperty('--artifact-photo-rotation-y', '0deg');
            viewerImage.style.setProperty('--artifact-photo-tilt-x', '0deg');
            imageOffsetY = 0;
            viewerContent.style.setProperty('--artifact-photo-offset-y', '0px');
            baseImageWidth = 0;
            baseImageHeight = 0;
            setZoom(1);
            if (viewer.parentElement !== document.body) {
                document.body.appendChild(viewer);
            }
            viewer.classList.add('is-open');
            if (viewerImage.complete) fitImageToViewer();
            viewer.setAttribute('aria-hidden', 'false');
            viewerImage.classList.remove('is-opening');
            void viewerImage.offsetWidth;
            viewerImage.classList.add('is-opening');
            const openingTimer = window.setTimeout(finishImageOpening, 700);
            viewerImage.addEventListener('animationend', event => {
                if (event.animationName !== 'artifact-photo-flip-in') return;
                window.clearTimeout(openingTimer);
                finishImageOpening();
            }, { once: true });
            viewer.querySelector('[data-artifact-image-zoom-close]').focus();
            if (sourceModal && window.bootstrap) {
                bootstrap.Modal.getOrCreateInstance(sourceModal).hide();
            }
            return;
        }
        if (event.target === viewer || event.target.closest('[data-artifact-image-zoom-close]')) {
            closeViewer();
        }
        if (event.target === viewerImage) {
            if (suppressDraggedImageClick) return;
            setZoom(zoomScale > 1 ? 1 : 2);
        }
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') closeViewer();
    });
})();
</script>
