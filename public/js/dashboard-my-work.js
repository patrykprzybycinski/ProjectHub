(() => {
    const panel = document.querySelector('[data-dashboard-my-work]');
    let pending = false;

    async function refresh() {
        if (document.hidden || pending || panel.contains(document.activeElement)) return;
        pending = true;
        panel.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch('/dashboard/my-work', {
                headers: {Accept: 'application/json'},
                cache: 'no-store',
                redirect: 'error',
            });
            if (!response.ok) throw new Error('Nie udało się odświeżyć zadań.');
            const {content} = await response.json();
            if (typeof content !== 'string') throw new Error('Nieprawidłowa odpowiedź panelu.');
            const fragment = new DOMParser().parseFromString(content, 'text/html');
            const next = fragment.querySelector('[data-dashboard-work-content]');
            const current = panel.querySelector('[data-dashboard-work-content]');
            if (next && !current.isEqualNode(next) && !panel.contains(document.activeElement)) {
                current.replaceWith(next);
            }
            panel.removeAttribute('data-refresh-error');
        } catch {
            if (!panel.hasAttribute('data-refresh-error')) {
                document.dispatchEvent(new CustomEvent('workspace:notice', {detail: 'Nie udało się odświeżyć zadań.'}));
            }
            panel.setAttribute('data-refresh-error', '');
        } finally {
            panel.removeAttribute('aria-busy');
            pending = false;
        }
    }

    window.addEventListener('focus', refresh);
    window.addEventListener('pageshow', event => { if (event.persisted) refresh(); });
    document.addEventListener('visibilitychange', refresh);
    window.setInterval(refresh, 30000);
})();
