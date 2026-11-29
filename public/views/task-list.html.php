<?php if ($tasks === []): ?>
    <p class="workspace-card workspace-empty">Brak zadań.</p>
<?php else: ?>
    <ul class="workspace-card workspace-list">
        <?php foreach ($tasks as $task): ?>
            <li class="workspace-row workspace-task workspace-task--<?= $task->status ?>" data-task-status="<?= $task->status ?>">
                <span class="workspace-task-mark" aria-hidden="true">
                    <?php if ($task->status === 'done'): ?>
                        <svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><use href="/icons/workspace.svg#check"/></svg>
                    <?php endif; ?>
                </span>
                <div>
                    <strong><a class="workspace-task-link" href="/tasks/<?= $task->id ?>/edit"><?= htmlspecialchars($task->title, ENT_QUOTES, 'UTF-8') ?></a></strong>
                    <?php if ($showTaskProject && $task->projectId !== null): ?>
                        <small><a href="/projects/<?= $task->projectId ?>"><?= htmlspecialchars($task->projectTitle ?? '', ENT_QUOTES, 'UTF-8') ?></a></small>
                    <?php endif; ?>
                </div>
                <span class="workspace-badge workspace-badge--<?= $task->status ?>"><?= $task->getStatusLabel() ?></span>
                <span class="workspace-task-date">
                    <?php if ($task->dueDate === null): ?>
                        Brak terminu
                    <?php else: ?>
                        <svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#calendar"/></svg>
                        <time datetime="<?= $task->dueDate->format('Y-m-d') ?>"><?= $task->dueDate->format('d.m.Y') ?></time>
                    <?php endif; ?>
                </span>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
