(() => {
    const form = document.querySelector('[data-task-project-form]');
    const project = form.elements.project_id;
    const selects = form.querySelectorAll('[data-project-options]');
    const teams = [...form.querySelectorAll('[data-task-team]')];
    const noTeam = form.querySelector('[data-task-team-no-project]');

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
        for (const team of teams) {
            team.hidden = team.dataset.taskTeam !== project.value;
            for (const checkbox of team.querySelectorAll('input[type="checkbox"]')) {
                checkbox.disabled = team.hidden;
            }
        }
        noTeam.hidden = teams.some(team => !team.hidden);
        noTeam.textContent = project.value === '' ? 'Wybierz projekt, aby zobaczyć jego zespół.' : 'Brak osób w zespole projektu.';
    }

    project.addEventListener('change', syncProjectOptions);
    syncProjectOptions();
})();
