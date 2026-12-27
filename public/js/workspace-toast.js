(() => {
    const toast = document.querySelector('[data-workspace-toast]');
    if (!toast) {
        return;
    }
    let hideTimer;
    let clearTimer;

    function clear() {
        window.clearTimeout(hideTimer);
        window.clearTimeout(clearTimer);
        toast.textContent = '';
        toast.removeAttribute('data-closing');
    }

    function scheduleHide() {
        hideTimer = window.setTimeout(() => {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                clear();
            } else {
                toast.setAttribute('data-closing', '');
                clearTimer = window.setTimeout(clear, 260);
            }
        }, 1940);
    }

    document.addEventListener('workspace:notice', event => {
        clear();
        toast.textContent = event.detail;
        scheduleHide();
    });
    if (toast.textContent !== '') {
        scheduleHide();
    }
    window.addEventListener('pagehide', clear);
})();
