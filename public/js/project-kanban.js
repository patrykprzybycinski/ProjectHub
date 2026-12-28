(() => {
    const board = document.querySelector('[data-kanban-board]');
    const columns = [...board.querySelectorAll('[data-kanban-status]')];
    const progress = document.querySelector('[data-kanban-progress]');
    let draggedTask = null;

    function updateCounts() {
        let total = 0;
        let done = 0;
        for (const column of columns) {
            const count = column.querySelector('[data-kanban-cards]').children.length;
            column.querySelector('[data-kanban-count]').textContent = count;
            column.querySelector('[data-kanban-empty]').hidden = count > 0;
            total += count;
            if (column.dataset.kanbanStatus === 'done') {
                done = count;
            }
        }
        progress.textContent = `${done} / ${total}`;
    }

    async function move(task, column, restoreFocus = false) {
        if (task.hasAttribute('aria-busy') || column.contains(task)) {
            return;
        }

        const targetStatus = column.dataset.kanbanStatus;
        const form = task.querySelector('[data-kanban-move]');
        const body = new FormData(form);
        body.set('status', targetStatus);
        const menu = task.querySelector('details');
        task.setAttribute('aria-busy', 'true');
        menu.open = false;
        let errorMessage = 'Nie udało się przenieść zadania. Odśwież tablicę i spróbuj ponownie.';

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body,
                redirect: 'error',
            });
            const result = await response.json();
            if (!response.ok) {
                if (typeof result.error === 'string') errorMessage = result.error;
                throw new Error();
            }
            const destination = columns.find(item => item.dataset.kanbanStatus === result.status);
            if (result.taskId !== Number(task.dataset.kanbanTask) || !destination || typeof result.message !== 'string') {
                throw new Error();
            }
            destination.querySelector('[data-kanban-cards]').prepend(task);
            for (const button of form.querySelectorAll('button[name="status"]')) {
                button.hidden = button.value === result.status;
            }
            updateCounts();
            document.dispatchEvent(new CustomEvent('workspace:notice', {detail: result.message}));
        } catch {
            document.dispatchEvent(new CustomEvent('workspace:notice', {detail: errorMessage}));
        } finally {
            task.removeAttribute('aria-busy');
            if (restoreFocus) {
                menu.querySelector('summary').focus();
            }
        }
    }

    board.addEventListener('submit', event => {
        const status = event.submitter?.value;
        const column = columns.find(item => item.dataset.kanbanStatus === status);
        if (event.target.matches('[data-kanban-move]') && column) {
            event.preventDefault();
            void move(event.target.closest('[data-kanban-task]'), column, true);
        }
    });

    board.addEventListener('keydown', event => {
        const menu = event.target.closest('details[open]');
        if (event.key === 'Escape' && menu) {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });

    for (const task of board.querySelectorAll('[data-kanban-task]')) {
        task.draggable = true;
        task.addEventListener('dragstart', event => {
            if (event.target !== task || task.hasAttribute('aria-busy')) {
                event.preventDefault();
                return;
            }
            draggedTask = task;
            event.dataTransfer.effectAllowed = 'move';
            event.dataTransfer.setData('text/plain', 'Kanban');
            task.classList.add('is-dragging');
        });
        task.addEventListener('dragend', () => {
            task.classList.remove('is-dragging');
            draggedTask = null;
            for (const column of columns) {
                column.classList.remove('is-drop-target');
            }
        });
    }

    for (const column of columns) {
        column.addEventListener('dragover', event => {
            if (draggedTask && !column.contains(draggedTask)) {
                event.preventDefault();
                event.dataTransfer.dropEffect = 'move';
                column.classList.add('is-drop-target');
            }
        });
        column.addEventListener('dragleave', event => {
            if (!column.contains(event.relatedTarget)) {
                column.classList.remove('is-drop-target');
            }
        });
        column.addEventListener('drop', event => {
            if (draggedTask && !column.contains(draggedTask)) {
                event.preventDefault();
                column.classList.remove('is-drop-target');
                void move(draggedTask, column);
            }
        });
    }
})();
