(() => {
    const count = document.querySelector('#project-stage-count');
    if (!count) {
        return;
    }

    const rows = [...document.querySelectorAll('[data-project-stage]')];
    const controls = count.closest('.workspace-field');
    function updateRows() {
        for (const row of rows) {
            const enabled = Number(row.dataset.projectStage) <= Number(count.value);
            row.hidden = !enabled;
            for (const field of row.querySelectorAll('input')) {
                field.disabled = !enabled;
            }
        }
    }

    controls.hidden = false;
    count.disabled = false;
    updateRows();
    count.addEventListener('change', updateRows);
    window.addEventListener('pageshow', updateRows);
})();
