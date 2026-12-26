<?php $scrollAnnouncements = count($announcements) >= 3; ?>
<main class="workspace-main workspace-dashboard">
    <section class="workspace-card dashboard-announcements" aria-labelledby="announcements">
        <div class="workspace-heading workspace-heading--compact">
            <h2 id="announcements">
                <span class="workspace-icon"><svg class="workspace-glyph" aria-hidden="true"><use href="/icons/workspace.svg#megaphone"/></svg></span>
                Ogłoszenia
            </h2>
        </div>

        <details class="dashboard-announcement-editor"<?= $announcementError !== null ? ' open' : '' ?>>
            <summary class="workspace-action">
                <svg class="workspace-glyph" aria-hidden="true"><use href="/icons/workspace.svg#plus"/></svg>
                Dodaj ogłoszenie
            </summary>
            <form class="dashboard-announcement-form" method="post" action="/dashboard/announcements">
                <?php if ($announcementError !== null): ?>
                    <p class="workspace-form-error" role="alert"><?= htmlspecialchars($announcementError, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
                <div class="workspace-field">
                    <label for="announcement-title">Tytuł</label>
                    <input id="announcement-title" name="title" maxlength="120" value="<?= htmlspecialchars($announcementTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
                </div>
                <div class="workspace-field">
                    <label for="announcement-message">Treść ogłoszenia</label>
                    <textarea id="announcement-message" name="message" rows="4" maxlength="2000" required><?= htmlspecialchars($announcementMessage, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                </div>
                <button type="submit" class="workspace-action">Opublikuj</button>
            </form>
        </details>

        <ul class="workspace-list<?= $scrollAnnouncements ? ' dashboard-announcement-list--scrollable' : '' ?>"<?= $scrollAnnouncements ? ' tabindex="0" aria-labelledby="announcements"' : '' ?>>
            <?php if ($announcements === []): ?>
                <li class="workspace-empty">Nie ma jeszcze ogłoszeń.</li>
            <?php endif; ?>
            <?php foreach ($announcements as $announcement): ?>
                <?php $publishedAt = (new DateTimeImmutable($announcement['created_at']))->setTimezone($today->getTimezone()); ?>
                <li class="workspace-row">
                    <time class="workspace-meta" datetime="<?= $publishedAt->format(DATE_ATOM) ?>"><?= $publishedAt->format('d.m.Y · H:i') ?></time>
                    <strong><?= htmlspecialchars($announcement['title'], ENT_QUOTES, 'UTF-8') ?></strong>
                    <p class="dashboard-announcement-message"><?= htmlspecialchars($announcement['message'], ENT_QUOTES, 'UTF-8') ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="workspace-section" aria-labelledby="upcoming-tasks">
        <div class="workspace-heading workspace-heading--compact">
            <h2 id="upcoming-tasks">Najbliższe terminy zadań</h2>
            <a class="workspace-meta" href="/tasks?scope=all">Wszystkie zadania</a>
        </div>
        <?php if ($upcomingTasks === []): ?>
            <p class="workspace-card workspace-empty">Brak nadchodzących terminów.</p>
        <?php else: ?>
            <?php $tasks = $upcomingTasks; $showTaskProject = true; ?>
            <?php require __DIR__ . '/task-list.html.php'; ?>
        <?php endif; ?>
    </section>

    <div class="workspace-section workspace-split">
        <section aria-labelledby="active-projects">
            <div class="workspace-heading workspace-heading--compact">
                <h2 id="active-projects">Aktywne projekty</h2>
                <a class="workspace-meta" href="/projects">Wszystkie projekty</a>
            </div>
            <?php if ($activeProjects === []): ?>
                <p class="workspace-card workspace-empty">Brak aktywnych projektów.</p>
            <?php else: ?>
                <ul class="workspace-card workspace-list">
                    <?php foreach ($activeProjects as $project): ?>
                        <li class="workspace-row">
                            <span class="workspace-icon"><svg class="workspace-glyph" aria-hidden="true"><use href="/icons/workspace.svg#folder"/></svg></span>
                            <a class="workspace-task-link" href="/projects/<?= $project->getId() ?>"><?= htmlspecialchars($project->getTitle(), ENT_QUOTES, 'UTF-8') ?></a>
                            <?php if ($project->dueDate !== null): ?>
                                <time class="workspace-meta" datetime="<?= $project->dueDate ?>"><?= (new DateTimeImmutable($project->dueDate))->format('d.m.Y') ?></time>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section aria-labelledby="today-tasks">
            <div class="workspace-heading workspace-heading--compact">
                <h2 id="today-tasks">Zadania na dziś</h2>
                <time class="workspace-meta" datetime="<?= $today->format('Y-m-d') ?>"><?= $today->format('d.m.Y') ?></time>
            </div>
            <?php if ($todayTasks === []): ?>
                <p class="workspace-card workspace-empty">Brak zadań z terminem na dziś.</p>
            <?php else: ?>
                <?php $tasks = $todayTasks; $showTaskProject = true; ?>
                <?php require __DIR__ . '/task-list.html.php'; ?>
            <?php endif; ?>
        </section>
    </div>
</main>
