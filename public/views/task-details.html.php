<?php
$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$scrollHistory = count($history) > 2;
?>
<main class="workspace-main">
    <a class="workspace-back" href="<?= $returnUrl ?>">
        <svg class="workspace-glyph" aria-hidden="true"><use href="/icons/workspace.svg#back"/></svg>
        <?= $stageName === null ? 'Moje zadania' : 'Wróć do Kanbana' ?>
    </a>
    <header class="workspace-heading workspace-task-detail-heading">
        <div>
            <h1><?= $escape($task->title) ?></h1>
            <?php if ($task->projectTitle !== null): ?>
                <p class="workspace-meta"><a href="/projects/<?= $task->projectId ?>"><?= $escape($task->projectTitle) ?></a><?= $stageName === null ? '' : ' · ' . $escape($stageName) ?></p>
            <?php endif; ?>
        </div>
        <?php if ($canEditTask): ?>
            <a class="workspace-action" href="/tasks/<?= $task->id ?>/edit">Edytuj zadanie</a>
        <?php endif; ?>
    </header>

    <div class="workspace-task-details">
        <section class="workspace-card workspace-task-detail-info" aria-labelledby="task-info">
            <h2 id="task-info">Szczegóły zadania</h2>
            <dl class="workspace-record-meta">
                <div><dt>Status</dt><dd><span class="workspace-badge workspace-badge--<?= $task->status ?>"><?= $task->getStatusLabel() ?></span></dd></div>
                <div><dt>Priorytet</dt><dd><?= Task::PRIORITIES[$task->priority] ?></dd></div>
                <div><dt>Rozpoczęcie</dt><dd><?= $task->startDate?->format('d.m.Y') ?? 'Nieustalone' ?></dd></div>
                <div><dt>Zakończenie</dt><dd><?= $task->dueDate?->format('d.m.Y') ?? 'Nieustalone' ?></dd></div>
            </dl>
            <section aria-labelledby="task-team">
                <h3 id="task-team">Zespół</h3>
                <?php if ($task->assignees === []): ?>
                    <p class="workspace-meta">Bez przypisania</p>
                <?php else: ?>
                    <ul class="workspace-team">
                        <?php foreach ($task->assignees as $name): ?><li><?= $escape($name) ?></li><?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
            <section aria-labelledby="task-description-title">
                <h3 id="task-description-title">Opis</h3>
                <p class="workspace-task-detail-description"><?= $escape($task->description ?? 'Brak opisu.') ?></p>
            </section>
            <section aria-labelledby="task-estimate-title">
                <h3 id="task-estimate-title">Estymacja</h3>
                <?php if ($task->estimateHours === null): ?><p class="workspace-meta">Brak estymacji</p><?php endif; ?>
                <?php require __DIR__ . '/partials/task-estimate.html.php'; ?>
            </section>
        </section>

        <div class="workspace-task-time">
            <section class="workspace-card workspace-task-detail-info" aria-labelledby="task-time-log">
                <h2 id="task-time-log">Logowanie czasu</h2>
                <?php if ($canLogTime): ?>
                    <form class="workspace-task-time-form" method="post" action="<?= $action ?>">
                        <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
                        <?php require __DIR__ . '/partials/time-entry-fields.html.php'; ?>
                        <button class="workspace-action" type="submit">Zaloguj czas</button>
                    </form>
                <?php else: ?>
                    <p class="workspace-meta">Czas mogą logować osoby przypisane do zadania w etapie projektu.</p>
                <?php endif; ?>
            </section>
            <section class="workspace-card workspace-task-detail-info" aria-labelledby="task-time-history">
                <h2 id="task-time-history">Historia czasu</h2>
                <?php if ($history === []): ?>
                    <p class="workspace-empty">Brak wpisów czasu zespołu.</p>
                <?php else: ?>
                    <ul class="workspace-task-time-history<?= $scrollHistory ? ' workspace-task-time-history--scrollable workspace-scrollbar' : '' ?>"<?= $scrollHistory ? ' data-task-time-history tabindex="0" aria-labelledby="task-time-history"' : '' ?>>
                        <?php foreach ($history as $entry): ?>
                            <li>
                                <div class="workspace-task-time-entry">
                                    <strong><?= $escape($entry->authorName ?? 'Użytkownik') ?></strong>
                                    <span class="workspace-badge"><?= TimeEntry::formatDuration($entry->minutes) ?></span>
                                </div>
                                <time class="workspace-meta" datetime="<?= $escape($entry->workedOn) ?>"><?= (new DateTimeImmutable($entry->workedOn))->format('d.m.Y') ?></time>
                                <p><?= $escape($entry->description) ?></p>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>
    </div>
</main>
<?php if ($scrollHistory): ?>
    <script src="<?= $assetUrl('js/task-time-history.js') ?>" defer></script>
<?php endif; ?>
<?php if (isset($taskEditor)): ?>
    <?php require __DIR__ . '/partials/task-editor.html.php'; ?>
<?php endif; ?>
