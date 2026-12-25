<?php
$taskCount = count($tasks);
$finishedTasks = count(array_filter($tasks, static fn (Task $task): bool => $task->status === 'done'));
$progress = $taskCount > 0 ? (int) round(100 * $finishedTasks / $taskCount) : null;
$stageCounts = array_fill_keys(array_keys($stages), 0);
foreach ($tasks as $task) {
    if (isset($stageCounts[$task->stage])) {
        $stageCounts[$task->stage]++;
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
            <h1><?= htmlspecialchars($project->getTitle(), ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="workspace-description"><?= nl2br(htmlspecialchars($project->getDescription() ?? 'Brak opisu.', ENT_QUOTES, 'UTF-8')) ?></p>
        </div>
        <span class="workspace-badge workspace-badge--<?= $project->getState() ?>"><?= $project->getStatusLabel() ?></span>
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
            <?php foreach ($stages as $position => $name): ?>
                <a class="workspace-card workspace-stage" href="/projects/<?= $project->getId() ?>/stages/<?= $position ?>">
                    <span class="workspace-meta">Etap <?= $position ?></span>
                    <strong><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></strong>
                    <span class="workspace-meta">Zadania: <?= $stageCounts[$position] ?></span>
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
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <button class="workspace-action workspace-action--danger" type="submit"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#trash"/></svg> Usuń projekt</button>
            </form>
        </div>
    </section>
</main>
