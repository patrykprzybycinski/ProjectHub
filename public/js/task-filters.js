(() => {
    const section = document.querySelector('[data-task-list]');
    const filters = section?.querySelector('[data-task-filters]');
    if (!filters) {
        return;
    }

    const buttons = Array.from(filters.querySelectorAll('[data-task-filter]'));
    const rows = Array.from(section.querySelectorAll('[data-task-status]'));
    const counter = filters.querySelector('[data-task-count]');
    const empty = section.querySelector('[data-task-empty]');

    for (const button of buttons) {
        button.addEventListener('click', () => {
            const status = button.dataset.taskFilter;
            let visible = 0;
            for (const row of rows) {
                const matches = status === 'all' || row.dataset.taskStatus === status;
                row.hidden = !matches;
                visible += Number(matches);
            }
            for (const filter of buttons) {
                filter.setAttribute('aria-pressed', String(filter === button));
            }
            counter.textContent = `Wyniki: ${visible}`;
            empty.hidden = visible > 0;
        });
    }
    filters.hidden = false;
})();
