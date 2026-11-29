<main class="workspace-main workspace-main--narrow">
    <header class="workspace-heading">
        <div>
            <h1>Moje zadania</h1>
            <p class="workspace-description">Statusy, projekty i terminy zadań.</p>
        </div>
        <a class="workspace-action" href="/tasks/new"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#plus"/></svg> Nowe zadanie</a>
    </header>

    <section aria-labelledby="task-list" data-task-list>
        <div class="workspace-heading workspace-heading--compact">
            <h2 id="task-list">Lista zadań</h2>
            <span class="workspace-badge workspace-badge--active"><?= $completedCount ?> z <?= count($tasks) ?> ukończonych</span>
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
        <?php $showTaskProject = true; ?>
        <?php require __DIR__ . '/task-list.html.php'; ?>
        <p class="workspace-card workspace-empty" data-task-empty hidden>Brak zadań o wybranym statusie.</p>
    </section>

    <?php if ($tasks !== []): ?>
        <dl class="workspace-stats workspace-stats--compact workspace-section">
            <div class="workspace-card workspace-stat">
                <dt>Otwarte zadania</dt>
                <dd><strong><?= count($tasks) - $completedCount ?></strong></dd>
            </div>
            <div class="workspace-card workspace-stat">
                <dt>Najbliższy termin otwartego zadania</dt>
                <dd><strong><?= $nextDueDate?->format('d.m.Y') ?? 'Brak' ?></strong></dd>
            </div>
            <div class="workspace-card workspace-stat">
                <dt>Ukończone zadania</dt>
                <dd><strong><?= (int) round(100 * $completedCount / count($tasks)) ?>%</strong></dd>
            </div>
        </dl>
    <?php endif; ?>
</main>
