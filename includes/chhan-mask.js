(function () {
    const masks = Array.from(document.querySelectorAll('[data-chhan-mask]'));

    if (masks.length === 0) {
        return;
    }

    const resetMask = function () {
        masks.forEach(function (mask) {
            const head = mask.querySelector('[data-chhan-head]');
            if (head) {
                head.setAttribute('transform', 'translate(0 0)');
            }

            mask.querySelectorAll('[data-chhan-pupil]').forEach(function (pupil) {
                pupil.setAttribute('transform', 'translate(0 0)');
            });
        });
    };

    const trackPointer = function (event) {
        masks.forEach(function (mask) {
            const bounds = mask.getBoundingClientRect();
            const centerX = bounds.left + bounds.width / 2;
            const centerY = bounds.top + bounds.height / 2;
            const deltaX = event.clientX - centerX;
            const deltaY = event.clientY - centerY;
            const distance = Math.hypot(deltaX, deltaY);

            if (distance === 0) {
                resetMask();
                return;
            }

            const movement = Math.min(2.2, distance / 90);
            const offsetX = deltaX / distance * movement;
            const offsetY = deltaY / distance * movement;
            const head = mask.querySelector('[data-chhan-head]');

            if (head) {
                head.setAttribute(
                    'transform',
                    'translate('
                    + (offsetX * .4).toFixed(2) + ' '
                    + (offsetY * .4).toFixed(2) + ')'
                );
            }

            mask.querySelectorAll('[data-chhan-pupil]').forEach(function (pupil) {
                pupil.setAttribute(
                    'transform',
                    'translate(' + offsetX.toFixed(2) + ' ' + offsetY.toFixed(2) + ')'
                );
            });
        });
    };

    window.addEventListener('pointermove', trackPointer, { passive: true });
    window.addEventListener('pointerleave', resetMask);
})();
