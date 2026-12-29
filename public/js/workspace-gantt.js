(() => {
    const gantt = document.querySelector('[data-gantt]');
    if (!gantt) return;

    const calendar = gantt.querySelector('.gantt-calendar');
    const today = gantt.dataset.todayPosition;
    if (calendar && today !== undefined && gantt.scrollLeft === 0) {
        const labelWidth = gantt.querySelector('.gantt-head-label').offsetWidth;
        const visibleTimeline = gantt.clientWidth - labelWidth;
        const todayOffset = calendar.offsetWidth * Number(today) / 100;
        if (todayOffset > visibleTimeline) {
            gantt.scrollLeft = todayOffset - visibleTimeline / 2;
        }
    }

    for (const button of gantt.querySelectorAll('[data-gantt-toggle]')) {
        const tasks = document.getElementById(button.getAttribute('aria-controls'));
        if (!tasks) continue;

        button.hidden = false;
        button.addEventListener('click', () => {
            tasks.hidden = !tasks.hidden;
            button.setAttribute('aria-expanded', String(!tasks.hidden));
        });
    }
})();
