<div class="modal fade artifact-detail-modal" id="artifactDetailModal" tabindex="-1"
     aria-label="Chi tiết hiện vật" data-machine-translate-attribute="aria-label" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable artifact-detail-modal-dialog">
        <div class="modal-content border-0 shadow artifact-detail-modal-content">
            <button type="button" class="btn-close artifact-detail-modal-close"
                    data-bs-dismiss="modal" aria-label="Đóng"
                    data-machine-translate-attribute="aria-label"></button>
            <div class="modal-body p-0" id="artifactDetailModalBody">
                <p class="text-center text-muted mb-0" data-machine-translate>Đang tải thông tin hiện vật...</p>
            </div>
        </div>
    </div>
</div>
<style>
    .artifact-detail-modal-dialog {
        width: calc(100vw - 2rem);
        max-width: 1240px;
        margin: .75rem auto;
    }
    .artifact-detail-modal-content {
        position: relative;
        max-height: calc(100vh - 1.5rem);
        overflow: hidden;
        border-radius: 1rem;
        background: #fff;
    }
    .artifact-detail-modal .modal-body {
        max-height: calc(100vh - 1.5rem);
        overflow: auto;
        border-radius: 1rem;
    }
    .artifact-detail-modal-close {
        position: absolute;
        z-index: 5;
        top: .9rem;
        right: .9rem;
        padding: .8rem;
        border-radius: 50%;
        background-color: rgba(255, 255, 255, .92);
        opacity: .9;
    }
    #artifactDetailModal #artifactDetailContent {
        display: grid;
        grid-template-columns: minmax(0, 1.08fr) minmax(0, .92fr);
        min-height: calc(100vh - 2rem);
        max-width: none;
        margin: 0;
        padding: clamp(1.5rem, 4vw, 3.5rem);
        gap: clamp(1.5rem, 4vw, 3.5rem);
    }
    #artifactDetailModal .artifact-detail-visual { top: 1.5rem; }
    #artifactDetailModal #artifactDetailContent .artifact-detail-image-zoom {
        min-height: min(68vh, 720px);
        border-radius: .65rem;
    }
    #artifactDetailModal #artifactDetailContent .artifact-detail-image-zoom img {
        max-height: 68vh;
    }
    @media (max-width: 767.98px) {
        .artifact-detail-modal-dialog {
            width: calc(100vw - 1rem);
            margin: .5rem auto;
        }
        #artifactDetailModal #artifactDetailContent {
            padding: 3.5rem 1rem 1.5rem;
            gap: 1.25rem;
        }
        #artifactDetailModal #artifactDetailContent .artifact-detail-image-zoom {
            min-height: min(48vh, 390px);
        }
        #artifactDetailModal #artifactDetailContent .artifact-detail-image-zoom img {
            max-height: 48vh;
        }
    }
    @media (max-width: 575.98px) {
        #artifactDetailModal #artifactDetailContent {
            grid-template-columns: 1fr;
            min-height: 0;
        }
    }
    #artifactDetailModal.show .artifact-detail-modal-content {
        animation: artifact-detail-modal-open .48s cubic-bezier(.2,.8,.2,1) both;
    }
    #artifactDetailModal.show .artifact-detail-modal-image {
        animation: artifact-detail-image-flip .72s cubic-bezier(.2,.8,.2,1) .06s both;
        transform-style: preserve-3d;
        backface-visibility: hidden;
    }
    .artifact-detail-modal-info {
        opacity: 0;
        transform: translateY(14px);
    }
    #artifactDetailModal.show .artifact-detail-modal-info {
        animation: artifact-detail-info-reveal .4s ease .38s both;
    }
    @keyframes artifact-detail-modal-open {
        from { opacity: 0; transform: translateY(18px) scale(.975); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    @keyframes artifact-detail-image-flip {
        0% { opacity: 0; transform: perspective(900px) rotateY(-76deg) scale(.94); }
        70% { opacity: 1; transform: perspective(900px) rotateY(8deg) scale(1.01); }
        100% { opacity: 1; transform: perspective(900px) rotateY(0) scale(1); }
    }
    @keyframes artifact-detail-info-reveal {
        to { opacity: 1; transform: translateY(0); }
    }
    @media (prefers-reduced-motion: reduce) {
        #artifactDetailModal.show .artifact-detail-modal-content,
        #artifactDetailModal.show .artifact-detail-modal-image,
        #artifactDetailModal.show .artifact-detail-modal-info {
            animation: none;
            opacity: 1;
            transform: none;
        }
    }
</style>
<script>
(() => {
    const modalElement = document.getElementById('artifactDetailModal');
    const modalBody = document.getElementById('artifactDetailModalBody');
    if (!modalElement || !modalBody) return;

    let activeRequest = 0;
    let requestController = null;

    const setLoadingMessage = () => {
        const message = document.createElement('p');
        message.className = 'text-center text-muted mb-0';
        message.setAttribute('data-machine-translate', '');
        message.textContent = 'Đang tải thông tin hiện vật...';
        modalBody.replaceChildren(message);
    };

    const loadArtifactDetails = async url => {
        const requestId = ++activeRequest;
        if (requestController) requestController.abort();
        requestController = new AbortController();
        setLoadingMessage();
        if (modalElement.parentElement !== document.body) {
            document.body.appendChild(modalElement);
        }
        bootstrap.Modal.getOrCreateInstance(modalElement).show();

        try {
            url.searchParams.set('fragment', '1');
            const response = await fetch(url.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: requestController.signal
            });
            if (!response.ok) {
                throw new Error('Artifact detail request failed with HTTP ' + response.status);
            }

            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const details = page.querySelector('#artifactDetailContent');
            if (!details) {
                throw new Error('Artifact details were not found in the response');
            }
            if (requestId !== activeRequest) return;

            modalBody.replaceChildren(document.importNode(details, true));
        } catch (error) {
            if (error.name === 'AbortError' || requestId !== activeRequest) return;
            console.error('Could not load artifact details:', error);
            const message = document.createElement('p');
            message.className = 'text-center text-danger mb-0';
            message.setAttribute('data-machine-translate', '');
            message.textContent = 'Không thể tải thông tin hiện vật. Vui lòng thử lại.';
            modalBody.replaceChildren(message);
        }
    };

    document.addEventListener('click', event => {
        const link = event.target.closest('[data-artifact-detail-modal]');
        if (!link || !window.bootstrap) return;

        const url = new URL(link.href, window.location.href);
        if (url.origin !== window.location.origin || !url.pathname.endsWith('/artifact_detail.php')) {
            return;
        }
        event.preventDefault();

        const sourceModal = link.closest('.modal.show');
        if (sourceModal && sourceModal !== modalElement) {
            const sourceInstance = bootstrap.Modal.getInstance(sourceModal);
            if (sourceInstance) {
                sourceModal.addEventListener('hidden.bs.modal', () => loadArtifactDetails(url), { once: true });
                sourceInstance.hide();
                return;
            }
        }
        loadArtifactDetails(url);
    });

    modalElement.addEventListener('click', event => {
        const closeButton = event.target instanceof Element
            ? event.target.closest('[data-bs-dismiss="modal"]')
            : null;
        if (!closeButton || !modalElement.contains(closeButton) || !window.bootstrap) return;

        event.preventDefault();
        bootstrap.Modal.getOrCreateInstance(modalElement).hide();
    });

    modalElement.addEventListener('hidden.bs.modal', () => {
        activeRequest++;
        if (requestController) requestController.abort();
        requestController = null;
        modalBody.replaceChildren();
    });
})();
</script>
<?php include 'includes/artifact-image-zoom.php'; ?>
