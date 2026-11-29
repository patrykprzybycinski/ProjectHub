<main class="workspace-main workspace-main--narrow">
    <header class="workspace-heading">
        <h1>Moje zadania</h1>
    </header>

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
        <?php $showTaskProject = true; ?>
        <?php require __DIR__ . '/task-list.html.php'; ?>
        <p class="workspace-card workspace-empty" data-task-empty hidden>Brak zadań o wybranym statusie.</p>
    </section>

</main>
