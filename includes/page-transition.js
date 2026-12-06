(() => {
    'use strict';

    const script = document.currentScript;
    const pageContainer = document.getElementById('museumPageContent');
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
    const pageSnapshots = new Map();
    const loadedScripts = new Set(
        Array.from(document.scripts)
            .map(item => item.src)
            .filter(Boolean)
    );
    let navigating = false;
    let spaHistoryEnabled = false;
    let currentPageId = '';

    if (pageContainer) {
        const state = window.history.state && typeof window.history.state === 'object'
            ? window.history.state
            : {};
        currentPageId = typeof state.museumPageId === 'string'
            ? state.museumPageId
            : 'museum-page-' + Date.now();
        window.history.replaceState(
            Object.assign({}, state, { museumPageId: currentPageId }),
            '',
            window.location.href
        );
    }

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

    const narrationIsPlaying = () => {
        const button = document.getElementById('museumNarrationButton');
        return button && button.classList.contains('btn-warning');
    };

    const isPublicDestination = url => {
        return url.origin === window.location.origin
            && !url.pathname.includes('/admin/')
            && !url.pathname.includes('/api/')
            && (url.pathname.endsWith('.php') || url.pathname.endsWith('/'));
    };

    const saveCurrentPage = () => {
        if (!pageContainer || !currentPageId) return;
        const fragment = document.createDocumentFragment();
        while (pageContainer.firstChild) {
            fragment.appendChild(pageContainer.firstChild);
        }
        pageSnapshots.set(currentPageId, {
            content: fragment,
            title: document.title,
            language: document.documentElement.lang,
            bodyClass: document.body.className,
            scrollY: window.scrollY
        });

        while (pageSnapshots.size > 8) {
            pageSnapshots.delete(pageSnapshots.keys().next().value);
        }
    };

    const updateNavigation = pathname => {
        document.querySelectorAll('.navbar-custom a.nav-link[href]').forEach(link => {
            const linkUrl = new URL(link.href, window.location.href);
            const isActive = linkUrl.pathname === pathname
                && /\/(register|review)\.php$/.test(pathname);
            link.classList.toggle('is-active', isActive);
            if (isActive) {
                link.setAttribute('aria-current', 'page');
            } else {
                link.removeAttribute('aria-current');
            }
        });
    };

    const updatePageMetadata = (page, url) => {
        document.title = page.title;
        const languagePicker = document.querySelector('[data-site-language]');
        document.documentElement.lang = languagePicker
            ? languagePicker.value
            : (page.documentElement.lang || 'vi');
        document.body.className = page.body.className;
        updateNavigation(url.pathname);
    };

    const showNavigationError = error => {
        console.error('Could not navigate without interrupting narration:', error);
        if (!pageContainer || pageContainer.querySelector('[data-pjax-error]')) return;
        const message = document.createElement('div');
        message.className = 'alert alert-danger m-3';
        message.setAttribute('role', 'alert');
        message.setAttribute('data-pjax-error', '');
        message.textContent = 'Không thể tải trang. Âm thanh vẫn đang phát; vui lòng thử lại.';
        pageContainer.prepend(message);
    };

    const executePageScripts = async (container, baseUrl) => {
        const scripts = Array.from(container.querySelectorAll('script'));
        for (const inertScript of scripts) {
            const type = (inertScript.getAttribute('type') || '').trim().toLowerCase();
            if (type && !['text/javascript', 'application/javascript', 'module'].includes(type)) {
                continue;
            }

            const activeScript = document.createElement('script');
            Array.from(inertScript.attributes).forEach(attribute => {
                activeScript.setAttribute(attribute.name, attribute.value);
            });

            if (inertScript.hasAttribute('src')) {
                const source = new URL(inertScript.getAttribute('src'), baseUrl).href;
                if (loadedScripts.has(source)) {
                    inertScript.remove();
                    continue;
                }
                activeScript.src = source;
                activeScript.async = false;
                await new Promise((resolve, reject) => {
                    activeScript.addEventListener('load', resolve, { once: true });
                    activeScript.addEventListener('error', () => {
                        reject(new Error('Could not load page script: ' + source));
                    }, { once: true });
                    inertScript.replaceWith(activeScript);
                });
                loadedScripts.add(source);
                continue;
            }

            activeScript.textContent = inertScript.textContent;
            inertScript.replaceWith(activeScript);
        }
    };

    const restorePage = id => {
        const snapshot = pageSnapshots.get(id);
        if (!snapshot) return false;
        pageSnapshots.delete(id);
        pageContainer.replaceChildren(snapshot.content);
        currentPageId = id;
        document.title = snapshot.title;
        document.documentElement.lang = snapshot.language;
        document.body.className = snapshot.bodyClass;
        const url = new URL(window.location.href);
        updateNavigation(url.pathname);
        window.scrollTo(0, snapshot.scrollY);
        return true;
    };

    const navigateTo = async (url, requestOptions, pushHistory, pageId) => {
        if (navigating || !pageContainer) return;
        navigating = true;
        if (!reducedMotion) overlay.classList.add('is-active');

        try {
            const headers = Object.assign(
                { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                requestOptions && requestOptions.headers
            );
            const response = await fetch(url.href, Object.assign({}, requestOptions, { headers: headers }));
            if (!response.ok) {
                throw new Error('Page request failed with HTTP ' + response.status);
            }

            const responseUrl = new URL(response.url, url.href);
            if (!isPublicDestination(responseUrl)) {
                throw new Error('The requested page is outside the public site');
            }
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const nextContainer = page.getElementById('museumPageContent');
            if (!nextContainer) {
                throw new Error('The requested page does not support persistent narration navigation');
            }

            if (pushHistory) {
                saveCurrentPage();
                pageId = 'museum-page-' + Date.now() + '-' + Math.random().toString(36).slice(2);
                window.history.pushState({ museumPageId: pageId }, '', responseUrl.href);
            } else {
                saveCurrentPage();
                if (!pageId) {
                    pageId = 'museum-page-' + Date.now();
                    window.history.replaceState({ museumPageId: pageId }, '', responseUrl.href);
                }
            }

            if (window.museumNarrationControllerInitialized) {
                const duplicateControls = nextContainer.querySelector('#museumNarrationControls');
                if (duplicateControls) duplicateControls.remove();
            }

            const nodes = Array.from(nextContainer.childNodes)
                .map(node => document.importNode(node, true));
            pageContainer.replaceChildren(...nodes);
            currentPageId = pageId;
            updatePageMetadata(page, responseUrl);
            await executePageScripts(pageContainer, responseUrl.href);
            spaHistoryEnabled = true;

            if (responseUrl.hash) {
                const target = document.getElementById(decodeURIComponent(responseUrl.hash.slice(1)));
                if (target) target.scrollIntoView();
            } else {
                window.scrollTo(0, 0);
            }
        } catch (error) {
            showNavigationError(error);
        } finally {
            navigating = false;
            overlay.classList.remove('is-active');
        }
    };

    const getFormRequest = (form, submitter) => {
        const method = submitter && submitter.hasAttribute('formmethod')
            ? submitter.formMethod
            : (form.method || 'get');
        const action = submitter && submitter.hasAttribute('formaction')
            ? submitter.formAction
            : (form.action || window.location.href);
        const url = new URL(action, window.location.href);
        const data = new FormData(form);
        if (submitter && submitter.name && !data.has(submitter.name)) {
            data.append(submitter.name, submitter.value);
        }

        if (method === 'get') {
            url.search = '';
            data.forEach((value, key) => {
                if (typeof value === 'string') url.searchParams.append(key, value);
            });
            return { url: url, options: { method: 'GET' } };
        }
        if (method !== 'post') return null;
        return { url: url, options: { method: 'POST', body: data } };
    };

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
        if (!link || link.hasAttribute('data-artifact-detail-modal')
            || link.hasAttribute('data-bs-toggle') || link.closest('.modal')
            || link.target || link.hasAttribute('download')) return;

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

        if (narrationIsPlaying() && isPublicDestination(destination) && pageContainer) {
            event.preventDefault();
            navigateTo(destination, null, true);
            return;
        }

        if (destination.origin !== window.location.origin) return;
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

    document.addEventListener('submit', event => {
        if (!narrationIsPlaying() || navigating || event.defaultPrevented
            || !pageContainer || !(event.target instanceof HTMLFormElement)
            || !pageContainer.contains(event.target)) {
            return;
        }

        const form = event.target;
        const submitter = event.submitter || null;
        const target = submitter && submitter.hasAttribute('formtarget')
            ? submitter.formTarget
            : form.target;
        if (target) return;
        const request = getFormRequest(form, submitter);
        if (!request || !isPublicDestination(request.url)) return;

        event.preventDefault();
        navigateTo(request.url, request.options, true);
    });

    window.addEventListener('popstate', event => {
        if (!spaHistoryEnabled || !pageContainer) return;
        const state = event.state;
        const pageId = state && typeof state.museumPageId === 'string'
            ? state.museumPageId
            : '';
        if (pageId && pageSnapshots.has(pageId)) {
            saveCurrentPage();
            restorePage(pageId);
            return;
        }
        navigateTo(new URL(window.location.href), null, false, pageId);
    });
})();
