(() => {
    const history = document.querySelector('[data-task-time-history]');
    const [first, second] = history.children;

    function sizeHistory() {
        const height = second.getBoundingClientRect().bottom - history.getBoundingClientRect().top + history.scrollTop;
        history.style.setProperty('--task-history-height', `${Math.ceil(height)}px`);
    }

    const observer = new ResizeObserver(sizeHistory);
    observer.observe(first);
    observer.observe(second);
    sizeHistory();
})();
