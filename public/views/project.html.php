<?php
$taskCount = count($tasks);
$finishedTasks = count(array_filter($tasks, static fn (Task $task): bool => $task->status === 'done'));
$progress = Project::taskProgress($finishedTasks, $taskCount);
$stageCounts = array_fill_keys(array_keys($stages), 0);
$stageDone = $stageCounts;
foreach ($tasks as $task) {
    if (isset($stageCounts[$task->stage])) {
        $stageCounts[$task->stage]++;
        if ($task->status === 'done') {
            $stageDone[$task->stage]++;
        }
    }
}
?>
<main class="workspace-main workspace-main--narrow">
    <div class="workspace-heading workspace-project-actions">
        <a class="workspace-back" href="/projects">
            <span class="workspace-icon"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#back"/></svg></span>
            Wróć do projektów
        </a>
        <div class="workspace-actions">
            <a class="workspace-action workspace-action--secondary" href="/projects/<?= $project->getId() ?>/edit"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#edit"/></svg> Edytuj</a>
            <a class="workspace-action" href="/tasks/new?project_id=<?= $project->getId() ?>"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#plus"/></svg> Dodaj zadanie</a>
        </div>
    </div>

    <header class="workspace-heading">
        <div>
            <span class="project-code">#<?= $project->code ?></span>
            <h1><?= htmlspecialchars($project->getTitle(), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="workspace-description"><?= nl2br(htmlspecialchars($project->getDescription() ?? 'Brak opisu.', ENT_QUOTES, 'UTF-8')) ?></p>
        </div>
        <div class="project-list-badges">
            <span class="workspace-badge workspace-badge--<?= $project->getState() ?>"><?= $project->getStatusLabel() ?></span>
            <span class="workspace-badge project-priority" data-priority="<?= $project->priority ?>"><?= Project::PRIORITIES[$project->priority] ?> priorytet</span>
        </div>
    </header>

    <?php if ($progress !== null): ?>
        <section class="workspace-card" aria-labelledby="project-progress">
            <div class="workspace-heading workspace-heading--compact">
                <h2 id="project-progress">Postęp zadań</h2>
                <strong class="workspace-progress-value"><?= $progress ?>%</strong>
            </div>
            <progress aria-labelledby="project-progress" value="<?= $progress ?>" max="100"></progress>
            <p class="workspace-progress-note"><?= $finishedTasks ?> z <?= $taskCount ?> zadań ukończonych</p>
        </section>
    <?php endif; ?>

    <section class="workspace-section" aria-labelledby="project-stages">
        <h2 id="project-stages">Etapy projektu</h2>
        <div class="workspace-stages">
            <?php foreach ($stages as $position => ['name' => $name, 'dueDate' => $stageDueDate]): ?>
                <a class="workspace-card workspace-stage" href="/projects/<?= $project->getId() ?>/stages/<?= $position ?>">
                    <span class="workspace-meta">Etap <?= $position ?></span>
                    <strong><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></strong>
                    <span class="workspace-meta"><?= $stageDone[$position] ?> / <?= $stageCounts[$position] ?> zadań ukończonych</span>
                    <?php if (isset($stageDueDate)): ?>
                        <?php $stageOverdue = $stageDueDate < $today && $stageDone[$position] < $stageCounts[$position]; ?>
                        <span class="workspace-meta<?= $stageOverdue ? ' workspace-overdue' : '' ?>">
                            Termin <time datetime="<?= $stageDueDate ?>"><?= (new DateTimeImmutable($stageDueDate))->format('d.m.Y') ?></time>
                            <?= $stageOverdue ? ' · Po terminie' : '' ?>
                        </span>
                    <?php else: ?>
                        <span class="workspace-meta">Bez terminu</span>
                    <?php endif; ?>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="workspace-section" aria-labelledby="project-team">
        <h2 id="project-team">Zespół</h2>
        <div class="workspace-card">
            <?php if ($members === []): ?>
                <p>Brak przypisanych osób.</p>
            <?php else: ?>
                <ul class="workspace-team">
                    <?php foreach ($members as $id => $email): ?>
                        <li><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?><?= (int) $id === $project->managerId ? ' · Kierownik' : '' ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </section>

    <section class="workspace-section" aria-labelledby="project-info">
        <h2 id="project-info">Informacje o projekcie</h2>
        <div class="workspace-card workspace-project-info">
            <dl class="project-metadata">
                <div>
                    <dt>Klient</dt>
                    <dd><?= htmlspecialchars($project->client ?? 'Nieprzypisany', ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div>
                    <dt>Kierownik</dt>
                    <dd><?= htmlspecialchars($members[$project->managerId] ?? 'Nieprzypisany', ENT_QUOTES, 'UTF-8') ?></dd>
                </div>
                <div>
                    <dt>Rozpoczęcie</dt>
                    <dd><?= $project->startDate === null ? 'Nieustalone' : (new DateTimeImmutable($project->startDate))->format('d.m.Y') ?></dd>
                </div>
                <div>
                    <dt>Termin zakończenia</dt>
                    <dd><?= $project->dueDate === null ? 'Nieustalony' : (new DateTimeImmutable($project->dueDate))->format('d.m.Y') ?></dd>
                </div>
                <div>
                    <dt>Utworzono</dt>
                    <dd><time datetime="<?= $project->getCreatedAt()->format(DATE_ATOM) ?>"><?= $project->getCreatedAt()->format('d.m.Y H:i') ?></time></dd>
                </div>
                <div>
                    <dt>Ostatnia zmiana</dt>
                    <dd><time datetime="<?= $project->getUpdatedAt()->format(DATE_ATOM) ?>"><?= $project->getUpdatedAt()->format('d.m.Y H:i') ?></time></dd>
                </div>
            </dl>
            <form method="post" action="/projects/<?= $project->getId() ?>/delete">
                <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
                <button class="workspace-action workspace-action--danger" type="submit"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#trash"/></svg> Usuń projekt</button>
            </form>
        </div>
    </section>
</main>
