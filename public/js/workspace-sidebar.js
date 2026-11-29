(() => {
    const root = document.documentElement;
    const toggle = document.querySelector('.workspace-sidebar-toggle');

    function updateToggle() {
        const expanded = root.dataset.sidebar !== 'collapsed';
        const label = expanded ? 'Zwiń pasek boczny' : 'Rozwiń pasek boczny';
        toggle.setAttribute('aria-expanded', String(expanded));
        toggle.setAttribute('aria-label', label);
        toggle.title = label;
    }

    toggle.addEventListener('click', () => {
        root.dataset.sidebar = root.dataset.sidebar === 'collapsed' ? 'expanded' : 'collapsed';
        updateToggle();
        try {
            localStorage.setItem('workspace-sidebar', root.dataset.sidebar);
        } catch {
            // The toggle also works when storage is unavailable.
        }
    });

    updateToggle();
    toggle.hidden = false;
})();
