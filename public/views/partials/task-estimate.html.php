<?php $estimatedMinutes = $task->estimatedMinutes(); ?>
<?php if ($estimatedMinutes !== null): ?>
    <div class="workspace-task-estimate"<?= $task->loggedMinutes > $estimatedMinutes ? ' data-over-budget' : '' ?>>
        <div class="workspace-meta workspace-task-estimate-label">
            <span>Wykorzystany czas</span>
            <strong><?= TimeEntry::formatDuration($task->loggedMinutes) ?> / <?= TimeEntry::formatDuration($estimatedMinutes) ?></strong>
        </div>
        <progress value="<?= min($task->loggedMinutes, $estimatedMinutes) ?>" max="<?= $estimatedMinutes ?>" aria-label="Wykorzystany czas: <?= TimeEntry::formatDuration($task->loggedMinutes) ?> z <?= TimeEntry::formatDuration($estimatedMinutes) ?>"></progress>
    </div>
<?php elseif ($task->loggedMinutes > 0): ?>
    <span class="workspace-meta">Zalogowano <?= TimeEntry::formatDuration($task->loggedMinutes) ?></span>
<?php endif; ?>
