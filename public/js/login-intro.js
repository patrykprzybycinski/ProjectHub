(() => {
    const intro = document.querySelector('.auth-intro');
    if (!intro) {
        return;
    }

    const form = document.querySelector('.auth-card');
    const skip = intro.querySelector('.auth-intro-skip');

    function finish(focusForm = false) {
        intro.remove();
        form.inert = false;
        if (focusForm) {
            form.querySelector('#email')?.focus({preventScroll: true});
        }
    }

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        finish();
        return;
    }

    form.inert = true;
    skip.addEventListener('click', () => {
        form.style.animation = 'none';
        finish(true);
    });
    intro.addEventListener('animationend', (event) => {
        if (event.target === intro && event.animationName === 'auth-intro-exit') {
            finish();
        }
    });
})();
