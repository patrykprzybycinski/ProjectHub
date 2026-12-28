<?php
$projectUrl = '/projects/' . $project->getId();
$boardUrl = $projectUrl . '/stages/' . $stage;
$newTaskUrl = $boardUrl . '/tasks/new';
$taskCount = array_sum(array_map('count', $columns));
$doneCount = count($columns['done']);
$stageDueDate = $stages[$stage]['dueDate'];
$canManageProject = $access->canManageProject($project->managerId);
?>
<main class="workspace-main workspace-kanban">
    <a class="workspace-back" href="<?= $projectUrl ?>">
        <svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#back"/></svg>
        <?= htmlspecialchars($project->getTitle(), ENT_QUOTES, 'UTF-8') ?>
    </a>
    <header class="workspace-heading workspace-board-heading">
        <div>
            <h1><?= htmlspecialchars($stages[$stage]['name'], ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="workspace-meta">
                <strong data-kanban-progress><?= $doneCount ?> / <?= $taskCount ?></strong> ukończonych
                <?php if (isset($stageDueDate)): ?>
                    · Termin etapu <time datetime="<?= $stageDueDate ?>"><?= (new DateTimeImmutable($stageDueDate))->format('d.m.Y') ?></time>
                <?php endif; ?>
            </p>
        </div>
        <?php if ($canManageProject): ?>
        <a class="workspace-action" href="<?= $newTaskUrl ?>">
            <svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#plus"/></svg>
            Dodaj zadanie
        </a>
        <?php endif; ?>
    </header>
    <nav class="workspace-stage-nav" aria-label="Etapy projektu">
        <?php foreach ($stages as $position => ['name' => $name]): ?>
            <a href="<?= $projectUrl ?>/stages/<?= $position ?>"<?= (int) $position === $stage ? ' aria-current="page"' : '' ?>><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="workspace-board" role="region" aria-label="Tablica Kanban" tabindex="0" data-kanban-board>
        <?php foreach (Task::STATUSES as $status => $label): ?>
            <section class="workspace-board-column" data-kanban-status="<?= $status ?>" aria-labelledby="board-<?= $status ?>">
                <header class="workspace-board-column-heading">
                    <h2 id="board-<?= $status ?>"><?= $label ?></h2>
                    <span class="workspace-board-count" data-kanban-count><?= count($columns[$status]) ?></span>
                    <?php if ($canManageProject): ?>
                    <a class="workspace-board-add" href="<?= $newTaskUrl ?>?status=<?= $status ?>" title="Dodaj zadanie do kolumny <?= $label ?>" aria-label="Dodaj zadanie do kolumny <?= $label ?>">
                        <svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#plus"/></svg>
                    </a>
                    <?php endif; ?>
                </header>
                <div class="workspace-board-cards" data-kanban-cards>
                    <?php foreach ($columns[$status] as $task): ?>
                        <?php
                        $assignee = $task->assigneeLabel();
                        $initial = '–';
                        if ($task->assignees !== [] && preg_match('/\A./us', $assignee, $character) === 1) {
                            $initial = $character[0];
                        }
                        $canMoveTask = $access->canMoveTask($project->managerId, $task->assignees);
                        ?>
                        <article class="workspace-board-task"<?= $canMoveTask ? ' data-kanban-task="' . $task->id . '"' : '' ?>>
                            <header class="workspace-board-card-heading">
                                <h3><a class="workspace-board-task-link" href="/tasks/<?= $task->id ?>" draggable="false"><?= htmlspecialchars($task->title, ENT_QUOTES, 'UTF-8') ?></a></h3>
                                <?php if ($canMoveTask): ?>
                                <details class="workspace-board-menu">
                                    <summary aria-label="Przenieś zadanie" title="Przenieś zadanie">···</summary>
                                    <form method="post" action="<?= $boardUrl ?>/tasks/<?= $task->id ?>/move" data-kanban-move>
                                        <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
                                        <?php foreach (Task::STATUSES as $target => $targetLabel): ?>
                                            <button type="submit" name="status" value="<?= $target ?>"<?= $target === $status ? ' hidden' : '' ?>><?= $targetLabel ?></button>
                                        <?php endforeach; ?>
                                    </form>
                                </details>
                                <?php endif; ?>
                            </header>
                            <?php if ($task->priority !== 'normal'): ?>
                                <span class="workspace-badge project-priority" data-priority="<?= $task->priority ?>"><?= Task::PRIORITIES[$task->priority] ?> priorytet</span>
                            <?php endif; ?>
                            <?php require __DIR__ . '/partials/task-estimate.html.php'; ?>
                            <footer class="workspace-board-card-footer">
                                <span class="workspace-board-assignee" title="<?= htmlspecialchars($assignee, ENT_QUOTES, 'UTF-8') ?>">
                                    <span class="workspace-board-avatar" aria-hidden="true"><?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?></span>
                                    <span><?= htmlspecialchars($assignee, ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                                <?php if ($task->dueDate !== null): ?>
                                    <span class="workspace-board-date"<?= $task->dueDate->format('Y-m-d') < $today ? ' data-overdue' : '' ?>>
                                        <svg class="workspace-glyph" width="14" height="14" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#calendar"/></svg>
                                        <time datetime="<?= $task->dueDate->format('Y-m-d') ?>" title="Termin <?= $task->dueDate->format('d.m.Y') ?>"><?= $task->dueDate->format('d.m') ?></time>
                                    </span>
                                <?php endif; ?>
                            </footer>
                        </article>
                    <?php endforeach; ?>
                </div>
                <p class="workspace-board-empty" data-kanban-empty<?= $columns[$status] === [] ? '' : ' hidden' ?>>Brak zadań</p>
            </section>
        <?php endforeach; ?>
    </div>
</main>
<?php if (isset($taskEditor)): ?>
    <?php require __DIR__ . '/partials/task-editor.html.php'; ?>
<?php endif; ?>
<script src="<?= $assetUrl('js/project-kanban.js') ?>" defer></script>
