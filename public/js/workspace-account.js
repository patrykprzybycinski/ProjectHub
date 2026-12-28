(() => {
    const menu = document.querySelector('.workspace-account');
    if (!menu) {
        return;
    }

    window.addEventListener('pageshow', event => {
        if (event.persisted) window.location.reload();
    });

    document.addEventListener('click', (event) => {
        if (menu.open && !menu.contains(event.target)) {
            menu.open = false;
        }
    });

    menu.addEventListener('keydown', (event) => {
        if (menu.open && event.key === 'Escape') {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });
})();
