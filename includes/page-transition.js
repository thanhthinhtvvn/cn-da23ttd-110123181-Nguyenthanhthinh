(() => {
    'use strict';

    const script = document.currentScript;
    const overlay = document.createElement('div');
    overlay.id = 'museumPageTransition';
    overlay.setAttribute('aria-hidden', 'true');

    const content = document.createElement('div');
    content.className = 'museum-transition-content';
    const mark = document.createElement('div');
    mark.className = 'museum-transition-mark';
    const icon = document.createElement('img');
    icon.src = script ? script.dataset.iconSrc || '' : '';
    icon.alt = '';
    mark.appendChild(icon);

    const title = document.createElement('div');
    title.className = 'museum-transition-title';
    title.dataset.machineTranslate = '';
    title.textContent = script ? script.dataset.label || 'Đang chuyển trang...' : 'Đang chuyển trang...';

    const progress = document.createElement('div');
    progress.className = 'museum-transition-line';
    content.append(mark, title, progress);
    overlay.appendChild(content);
    document.body.appendChild(overlay);

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const transitionKey = 'museum-page-transition-pending';
    const transitionDuration = reducedMotion ? 0 : 320;
    let navigating = false;

    try {
        if (sessionStorage.getItem(transitionKey) === '1') {
            sessionStorage.removeItem(transitionKey);
            if (!reducedMotion) {
                overlay.classList.add('is-active');
                window.setTimeout(() => overlay.classList.remove('is-active'), 180);
            }
        }
    } catch (error) {
        console.warn('Could not read page transition state:', error);
    }

    window.addEventListener('pageshow', () => {
        navigating = false;
        overlay.classList.remove('is-active');
    });

    document.addEventListener('click', event => {
        if (navigating || event.defaultPrevented || event.button !== 0
            || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (!link || link.target || link.hasAttribute('download')) return;

        const destination = new URL(link.href, window.location.href);
        if (destination.origin !== window.location.origin
            || !['http:', 'https:'].includes(destination.protocol)) {
            return;
        }
        if (destination.pathname === window.location.pathname
            && destination.search === window.location.search
            && destination.hash !== '') {
            return;
        }
        if (destination.href === window.location.href) return;

        event.preventDefault();
        navigating = true;
        try {
            if (!reducedMotion) sessionStorage.setItem(transitionKey, '1');
        } catch (error) {
            console.warn('Could not save page transition state:', error);
        }
        if (!reducedMotion) overlay.classList.add('is-active');
        window.setTimeout(() => window.location.assign(destination.href), transitionDuration);
    });
})();
