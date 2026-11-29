(() => {
    const form = document.querySelector('[data-task-project-form]');
    const project = form.elements.project_id;
    const selects = form.querySelectorAll('[data-project-options]');

    function syncProjectOptions() {
        for (const select of selects) {
            for (const group of select.querySelectorAll('optgroup')) {
                group.hidden = group.dataset.projectId !== project.value;
                group.disabled = group.hidden;
            }
            if (select.selectedOptions[0]?.parentElement.disabled) {
                select.selectedIndex = 0;
            }
            select.disabled = project.value === '';
        }
    }

    project.addEventListener('change', syncProjectOptions);
    syncProjectOptions();
})();
