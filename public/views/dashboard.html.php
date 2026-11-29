<main class="workspace-main workspace-dashboard">
    <header class="workspace-heading">
        <h1>Panel główny</h1>
        <div class="workspace-actions">
            <a class="workspace-action workspace-action--secondary" href="/projects/new">Nowy projekt</a>
            <a class="workspace-action" href="/tasks/new"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#plus"/></svg> Nowe zadanie</a>
        </div>
    </header>

    <dl class="workspace-stats workspace-stats--dashboard">
        <div class="workspace-card workspace-stat">
            <dt>Aktywne projekty <span class="workspace-icon"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#folder"/></svg></span></dt>
            <dd><strong><?= $activeProjects ?></strong> <a href="/projects">Zobacz projekty</a></dd>
        </div>
        <div class="workspace-card workspace-stat">
            <dt>Zadania w toku <span class="workspace-icon"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#checklist"/></svg></span></dt>
            <dd><strong><?= $activeTasks ?></strong> <a href="/tasks">Moje zadania</a></dd>
        </div>
        <div class="workspace-card workspace-stat">
            <dt>Czas w tygodniu <span class="workspace-icon"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#clock"/></svg></span></dt>
            <dd><strong><?= TimeEntry::formatDuration($weeklyMinutes) ?></strong> <a href="/time">Moje wpisy</a></dd>
        </div>
    </dl>

    <div class="workspace-section workspace-split">
        <section aria-labelledby="upcoming-tasks">
            <div class="workspace-heading workspace-heading--compact">
                <h2 id="upcoming-tasks">Najbliższe terminy</h2>
                <a class="workspace-meta" href="/tasks">Wszystkie zadania</a>
            </div>
            <?php if ($upcomingTasks === []): ?>
                <p class="workspace-card workspace-empty">Brak nadchodzących terminów.</p>
            <?php else: ?>
                <ul class="workspace-card workspace-list">
                    <?php foreach ($upcomingTasks as $task): ?>
                        <li class="workspace-row">
                            <span class="workspace-icon"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#calendar"/></svg></span>
                            <div>
                                <strong><a class="workspace-task-link" href="/tasks/<?= $task->id ?>/edit"><?= htmlspecialchars($task->title, ENT_QUOTES, 'UTF-8') ?></a></strong>
                                <?php if ($task->projectTitle !== null): ?>
                                    <small><?= htmlspecialchars($task->projectTitle, ENT_QUOTES, 'UTF-8') ?></small>
                                <?php endif; ?>
                            </div>
                            <time class="workspace-meta" datetime="<?= $task->dueDate->format('Y-m-d') ?>"><?= $task->dueDate->format('d.m') ?></time>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
        <section aria-labelledby="announcements">
            <div class="workspace-heading workspace-heading--compact">
                <h2 id="announcements">Ogłoszenia firmowe</h2>
            </div>
            <ul class="workspace-card workspace-list">
                <li class="workspace-row">
                    <span class="workspace-icon"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#megaphone"/></svg></span>
                    <div><strong>Nowa wersja systemu</strong><small>Wdrożenie w piątek o 20:00</small></div>
                </li>
                <li class="workspace-row">
                    <span class="workspace-icon"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#tool"/></svg></span>
                    <div><strong>Przerwa techniczna</strong><small>Planowana na niedzielę</small></div>
                </li>
            </ul>
        </section>
    </div>
</main>
