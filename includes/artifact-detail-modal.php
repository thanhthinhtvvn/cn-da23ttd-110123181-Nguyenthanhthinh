<div class="modal fade" id="artifactDetailModal" tabindex="-1" aria-labelledby="artifactDetailModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow artifact-detail-modal-content">
            <div class="modal-header text-white" style="background:#C8961E;">
                <h5 class="modal-title fw-bold" id="artifactDetailModalTitle" data-machine-translate>Chi tiết hiện vật</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Đóng" data-machine-translate-attribute="aria-label"></button>
            </div>
            <div class="modal-body p-3 p-md-4" id="artifactDetailModalBody">
                <p class="text-center text-muted mb-0" data-machine-translate>Đang tải thông tin hiện vật...</p>
            </div>
        </div>
    </div>
</div>
<style>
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

            modalBody.replaceChildren(
                ...Array.from(details.childNodes, node => document.importNode(node, true))
            );
        } catch (error) {
            if (error.name === 'AbortError' || requestId !== activeRequest) return;
            console.error('Could not load artifact details:', error);
            const message = document.createElement('p');
            message.className = 'text-center text-danger mb-0';
            message.setAttribute('data-machine-translate', '');
            message.textContent = 'Không thể tải thông tin hiện vật. Hãy thử quét lại.';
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
