(() => {
    const panel = document.querySelector('[data-dashboard-my-work]');
    let pending = false;

    async function refresh() {
        if (document.hidden || pending || panel.contains(document.activeElement)) return;
        pending = true;
        try {
            const response = await fetch('/dashboard/my-work', {cache: 'no-store', redirect: 'error'});
            if (!response.ok) return;
            const fragment = new DOMParser().parseFromString(await response.text(), 'text/html');
            const next = fragment.querySelector('[data-dashboard-work-content]');
            const current = panel.querySelector('[data-dashboard-work-content]');
            if (next && !current.isEqualNode(next) && !panel.contains(document.activeElement)) {
                current.replaceWith(next);
            }
        } catch {
            return;
        } finally {
            pending = false;
        }
    }

    window.addEventListener('focus', refresh);
    window.addEventListener('pageshow', event => { if (event.persisted) refresh(); });
    document.addEventListener('visibilitychange', refresh);
    window.setInterval(refresh, 30000);
})();
