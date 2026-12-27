<?php $escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); ?>
<main class="workspace-main">
    <form class="workspace-list-filters workspace-list-filters--compact" method="get" action="/tasks" aria-label="Filtr projektu dla zadań">
        <?php require __DIR__ . '/partials/project-filter.html.php'; ?>
        <div class="workspace-actions workspace-filter-actions">
            <button type="submit" class="workspace-action workspace-action--secondary">Filtruj</button>
            <?php if ($selectedProject !== null): ?>
                <a class="workspace-action workspace-action--secondary" href="/tasks">Wyczyść</a>
            <?php endif; ?>
        </div>
    </form>
    <section aria-labelledby="task-list" data-task-list>
        <div class="workspace-task-overview">
            <h2 id="task-list">Lista zadań</h2>
            <span class="workspace-meta"><strong><?= $completedCount ?> z <?= count($tasks) ?></strong> ukończonych</span>
            <?php if ($nextDueDate !== null): ?>
                <span class="workspace-meta">Najbliższy termin <time datetime="<?= $nextDueDate->format('Y-m-d') ?>"><?= $nextDueDate->format('d.m.Y') ?></time></span>
            <?php endif; ?>
        </div>
        <?php if ($tasks !== []): ?>
            <div class="workspace-filter-bar" data-task-filters hidden>
                <div class="workspace-filters" role="group" aria-label="Filtruj według statusu">
                    <button type="button" data-task-filter="all" aria-pressed="true">Wszystkie</button>
                    <?php foreach (Task::STATUSES as $state => $label): ?>
                        <button type="button" data-task-filter="<?= $state ?>" aria-pressed="false"><?= $label ?></button>
                    <?php endforeach; ?>
                </div>
                <span class="workspace-meta" role="status" data-task-count>Wyniki: <?= count($tasks) ?></span>
            </div>
        <?php endif; ?>
        <?php if ($tasks === []): ?>
            <p class="workspace-card workspace-empty"><?= $selectedProject === null ? 'Nie masz przypisanych zadań.' : 'Nie masz przypisanych zadań w tym projekcie.' ?></p>
        <?php else: ?>
            <ul class="workspace-card-list" aria-labelledby="task-list">
                <?php foreach ($tasks as $task): ?>
                    <?php $overdue = $task->dueDate !== null && $task->dueDate->format('Y-m-d') < $today && $task->status !== 'done'; ?>
                    <li class="workspace-card workspace-record-card workspace-task-card" data-state="<?= $task->status ?>" data-task-status="<?= $task->status ?>">
                        <div class="workspace-record-header">
                            <h3><a class="workspace-task-card-link" href="/tasks/<?= $task->id ?>"><?= $escape($task->title) ?></a></h3>
                            <span class="workspace-badge workspace-badge--<?= $task->status ?>"><?= $task->getStatusLabel() ?></span>
                        </div>
                        <div class="workspace-record-details">
                            <dl class="workspace-record-meta">
                                <div>
                                    <dt>Projekt</dt>
                                    <dd>
                                        <?php if ($task->projectId !== null && $task->projectTitle !== null): ?>
                                            <a class="workspace-task-card-project" href="/projects/<?= $task->projectId ?>"><?= $escape($task->projectTitle) ?></a>
                                        <?php else: ?>
                                            Bez projektu
                                        <?php endif; ?>
                                    </dd>
                                </div>
                                <?php if ($task->stage !== null): ?>
                                    <div>
                                        <dt>Etap</dt>
                                        <dd><?= $task->stage ?></dd>
                                    </div>
                                <?php endif; ?>
                                <div>
                                    <dt>Przypisano do</dt>
                                    <dd><?= $escape($task->assigneeLabel()) ?></dd>
                                </div>
                                <div>
                                    <dt>Termin</dt>
                                    <dd<?= $overdue ? ' class="workspace-overdue"' : '' ?>>
                                        <?php if ($task->dueDate !== null): ?>
                                            <time datetime="<?= $task->dueDate->format('Y-m-d') ?>"><?= $task->dueDate->format('d.m.Y') ?></time>
                                            <?php if ($overdue): ?><small>Po terminie</small><?php endif; ?>
                                        <?php else: ?>
                                            Bez terminu
                                        <?php endif; ?>
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <p class="workspace-card workspace-empty" data-task-empty hidden>Brak zadań o wybranym statusie.</p>
    </section>

</main>
