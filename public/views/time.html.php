<main class="workspace-main">
    <form class="workspace-list-filters workspace-list-filters--compact" method="get" action="/time" aria-label="Filtry czasu pracy">
        <?php require __DIR__ . '/partials/project-filter.html.php'; ?>
        <div class="workspace-field">
            <label for="filter-month">Miesiąc</label>
            <input id="filter-month" type="month" name="month" min="0001-01" max="9999-12" value="<?= $selectedMonth ?>">
        </div>
        <div class="workspace-actions workspace-filter-actions">
            <button type="submit" class="workspace-action workspace-action--secondary">Filtruj</button>
            <?php if ($selectedProject !== null || $selectedMonth !== ''): ?>
                <a class="workspace-action workspace-action--secondary" href="/time">Wyczyść</a>
            <?php endif; ?>
        </div>
    </form>
    <dl class="workspace-stats workspace-time-stats" aria-label="Zalogowany czas">
        <?php if ($monthTotal !== null): ?>
            <div class="workspace-card workspace-stat">
                <dt>Czas w miesiącu <?= $selectedMonth ?></dt>
                <dd><strong><?= TimeEntry::formatDuration($monthTotal) ?></strong></dd>
            </div>
        <?php else: ?>
        <?php foreach (['today' => ['Dziś', 'clock'], 'week' => ['W tym tygodniu', 'checklist'], 'month' => ['W tym miesiącu', 'calendar']] as $key => [$label, $icon]): ?>
            <div class="workspace-card workspace-stat">
                <dt><?= $label ?> <span class="workspace-icon"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#<?= $icon ?>"/></svg></span></dt>
                <dd><strong><?= TimeEntry::formatDuration($totals[$key]) ?></strong></dd>
            </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </dl>

    <section class="workspace-section" aria-labelledby="time-entries">
        <div class="workspace-heading workspace-heading--compact">
            <h2 id="time-entries">Moje wpisy</h2>
            <?php if ($entries !== []): ?><span class="workspace-meta">Liczba wpisów: <?= count($entries) ?></span><?php endif; ?>
        </div>
        <?php if ($entries === []): ?>
            <p class="workspace-card workspace-empty"><?= $selectedProject !== null || $selectedMonth !== '' ? 'Brak wpisów pasujących do filtrów.' : 'Brak zapisanych wpisów czasu.' ?></p>
        <?php else: ?>
            <ul class="workspace-card-list" aria-labelledby="time-entries">
                <?php foreach ($entries as $entry): ?>
                    <li class="workspace-card workspace-record-card workspace-time-card">
                        <div class="workspace-record-header">
                            <div>
                                <span class="workspace-meta">Dzień pracy</span>
                                <h3><time datetime="<?= $entry->workedOn ?>"><?= (new DateTimeImmutable($entry->workedOn))->format('d.m.Y') ?></time></h3>
                            </div>
                            <div class="workspace-time-total">
                                <span class="workspace-meta">Zalogowano</span>
                                <strong><?= TimeEntry::formatDuration($entry->minutes) ?></strong>
                            </div>
                        </div>
                        <div class="workspace-record-details workspace-time-details">
                            <div>
                                <?php if ($entry->taskTitle !== null): ?>
                                    <strong><?= htmlspecialchars($entry->taskTitle, ENT_QUOTES, 'UTF-8') ?></strong>
                                    <?php if ($entry->projectTitle !== null || $entry->stageName !== null): ?>
                                        <p class="workspace-meta workspace-time-description"><?= htmlspecialchars(implode(' · ', array_filter([$entry->projectTitle, $entry->stageName], static fn (?string $value): bool => $value !== null)), ENT_QUOTES, 'UTF-8') ?></p>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <span class="workspace-meta">Opis pracy</span>
                                <p class="workspace-time-description"><?= htmlspecialchars($entry->description, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                            </div>
                            <div class="workspace-actions" role="group" aria-label="Opcje wpisu">
                                <a class="workspace-action workspace-action--secondary" href="/time/<?= $entry->id ?>/edit">Edytuj</a>
                                <a class="workspace-action workspace-action--danger" href="/time/<?= $entry->id ?>/delete">Usuń</a>
                            </div>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</main>
