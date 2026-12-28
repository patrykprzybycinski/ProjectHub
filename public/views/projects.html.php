<?php
$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$labels = [
    'status' => ['Status', 'Wszystkie statusy'],
    'priority' => ['Priorytet', 'Wszystkie priorytety'],
    'deadline' => ['Termin końcowy', 'Wszystkie terminy'],
    'client' => ['Klient', 'Wszyscy klienci'],
    'manager' => ['Kierownik', 'Wszyscy kierownicy'],
    'progress' => ['Postęp zadań', 'Dowolny postęp'],
];
?>
<main class="workspace-main">
    <div class="project-list-toolbar">
        <form class="workspace-list-filters project-filters" method="get" action="/projects" aria-label="Filtry projektów">
            <div class="workspace-field">
                <label for="project-search">Szukaj projektu</label>
                <input id="project-search" type="search" name="q" maxlength="150" value="<?= $escape($filters['q']) ?>" placeholder="Nazwa, kod, klient lub kierownik">
            </div>
            <?php foreach ($labels as $key => [$label, $placeholder]): ?>
                <div class="workspace-field">
                    <label for="project-<?= $key ?>"><?= $label ?></label>
                    <select id="project-<?= $key ?>" name="<?= $key ?>">
                        <option value=""><?= $placeholder ?></option>
                        <?php foreach ($filterOptions[$key] as $value => $text): ?>
                            <option value="<?= $escape((string) $value) ?>"<?= (string) $value === $filters[$key] ? ' selected' : '' ?>><?= $escape($text) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endforeach; ?>
            <div class="workspace-actions workspace-filter-actions">
                <button type="submit" class="workspace-action workspace-action--secondary">Filtruj</button>
                <?php if ($hasFilters): ?>
                    <a class="workspace-action workspace-action--secondary" href="/projects">Wyczyść</a>
                <?php endif; ?>
            </div>
        </form>
        <a class="workspace-action" href="/projects/new">+ Nowy projekt</a>
    </div>

    <?php if ($projectCards === []): ?>
        <p class="workspace-card workspace-empty"><?= $hasFilters ? 'Brak projektów pasujących do filtrów.' : 'Brak projektów. Dodaj pierwszy projekt, aby rozpocząć.' ?></p>
    <?php else: ?>
        <ul class="workspace-card-list" aria-label="Lista projektów">
            <?php foreach ($projectCards as $card): ?>
                <?php
                $project = $card['project'];
                $projectUrl = '/projects/' . $project->getId();
                $cancelled = $project->getStatus() === 'cancelled';
                $overdue = $project->dueDate !== null && $project->dueDate < $today && !$cancelled && $project->getStatus() !== 'completed';
                $progress = Project::taskProgress($card['doneTasks'], $card['totalTasks']);
                ?>
                <li class="workspace-card workspace-record-card workspace-project-card" data-state="<?= $project->getState() ?>">
                    <div class="workspace-record-header">
                        <div class="workspace-record-identity">
                            <span class="project-code">#<?= Project::formatCode($project->code) ?></span>
                            <h2><a class="workspace-project-card-link" href="<?= $projectUrl ?>"><?= $escape($project->getTitle()) ?></a></h2>
                            <p><?= $escape($project->client ?? 'Bez przypisanego klienta') ?></p>
                        </div>
                        <div class="project-list-badges">
                            <span class="workspace-badge workspace-badge--<?= $project->getState() ?>"><?= $project->getStatusLabel() ?></span>
                            <span class="workspace-badge project-priority" data-priority="<?= $project->priority ?>"><?= Project::PRIORITIES[$project->priority] ?> priorytet</span>
                        </div>
                    </div>
                    <div class="workspace-record-details">
                        <dl class="workspace-record-meta">
                            <div>
                                <dt>Kierownik</dt>
                                <dd><?= $escape($card['manager'] ?? 'Nieprzypisany') ?></dd>
                            </div>
                            <div>
                                <dt>Termin końcowy</dt>
                                <dd<?= $overdue ? ' class="workspace-overdue"' : '' ?>>
                                    <?php if ($project->dueDate !== null): ?>
                                        <time datetime="<?= $project->dueDate ?>"><?= (new DateTimeImmutable($project->dueDate))->format('d.m.Y') ?></time>
                                        <?php if ($overdue): ?><small>Po terminie</small><?php endif; ?>
                                    <?php else: ?>
                                        Nieustalony
                                    <?php endif; ?>
                                </dd>
                            </div>
                            <div>
                                <dt>Etapy</dt>
                                <dd><?= $card['stages'] ?> <small><?= $card['scheduledStages'] ?> z terminem</small></dd>
                            </div>
                        </dl>
                        <div class="project-list-progress">
                            <div><span>Postęp zadań</span><?php if ($progress !== null): ?><strong><?= $progress ?>%</strong><?php endif; ?></div>
                            <?php if ($progress !== null): ?>
                                <progress value="<?= $progress ?>" max="100" aria-label="Procent ukończonych zadań"></progress>
                                <small><?= $card['doneTasks'] ?> z <?= $card['totalTasks'] ?> ukończonych</small>
                            <?php else: ?>
                                <small>Brak zadań</small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if ($access->canManageProject($project->managerId)): ?>
                    <div class="workspace-actions workspace-project-card-actions">
                        <a class="workspace-action" href="<?= $projectUrl ?>/edit?from=list" aria-label="Edytuj projekt <?= $escape($project->getTitle()) ?>">Edytuj</a>
                        <?php if (!$cancelled): ?>
                            <a class="workspace-action workspace-action--danger" href="<?= $projectUrl ?>/cancel" aria-label="Anuluj projekt <?= $escape($project->getTitle()) ?>">Anuluj projekt</a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</main>
<?php if (isset($projectEditor)): ?>
    <?php require __DIR__ . '/partials/project-editor.html.php'; ?>
<?php elseif (isset($cancelProject)): ?>
    <?php $project = $cancelProject; require __DIR__ . '/project-cancel.html.php'; ?>
<?php endif; ?>
