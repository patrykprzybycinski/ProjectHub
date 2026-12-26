<?php $escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
<main class="workspace-main">
    <div class="project-list-toolbar">
        <form class="project-filters" method="get" action="/projects">
            <div class="workspace-field">
                <label for="project-search">Szukaj projektu</label>
                <input id="project-search" type="search" name="q" maxlength="150" value="<?= $escape($search) ?>" placeholder="Nazwa, kod, klient lub kierownik">
            </div>
            <div class="workspace-field">
                <label for="project-status">Status</label>
                <select id="project-status" name="status">
                    <option value="">Wszystkie statusy</option>
                    <?php foreach (Project::STATUSES as $status => $label): ?>
                        <option value="<?= $status ?>"<?= $status === $statusFilter ? ' selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="workspace-action workspace-action--secondary">Filtruj</button>
            <?php if ($search !== '' || $statusFilter !== ''): ?>
                <a class="workspace-action workspace-action--secondary" href="/projects">Wyczyść</a>
            <?php endif; ?>
        </form>
        <a class="workspace-action" href="/projects/new">+ Nowy projekt</a>
    </div>

    <?php if ($projectCards === []): ?>
        <p class="workspace-card workspace-empty"><?= $search === '' && $statusFilter === '' ? 'Brak projektów. Dodaj pierwszy projekt, aby rozpocząć.' : 'Brak projektów pasujących do filtrów.' ?></p>
    <?php else: ?>
        <ul class="workspace-card-list" aria-label="Lista projektów">
            <?php foreach ($projectCards as $card): ?>
                <?php
                $project = $card['project'];
                $overdue = $project->dueDate !== null && $project->dueDate < $today && $project->getStatus() !== 'completed';
                $progress = Project::taskProgress($card['doneTasks'], $card['totalTasks']);
                ?>
                <li>
                    <a class="workspace-card workspace-record-card" data-state="<?= $project->getState() ?>" href="/projects/<?= $project->getId() ?>" aria-labelledby="project-title-<?= $project->getId() ?>">
                        <div class="workspace-record-header">
                            <div class="workspace-record-identity">
                                <span class="project-code">#<?= $project->code ?></span>
                                <h2 id="project-title-<?= $project->getId() ?>"><?= $escape($project->getTitle()) ?></h2>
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
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</main>
