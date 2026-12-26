<main class="workspace-main">
    <header class="workspace-heading workspace-heading--actions">
        <a class="workspace-action" href="/time/new">
            <svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#plus"/></svg>
            Zaloguj czas
        </a>
    </header>

    <dl class="workspace-stats workspace-time-stats" aria-label="Zalogowany czas">
        <?php foreach (['today' => ['Dziś', 'clock'], 'week' => ['W tym tygodniu', 'checklist'], 'month' => ['W tym miesiącu', 'calendar']] as $key => [$label, $icon]): ?>
            <div class="workspace-card workspace-stat">
                <dt><?= $label ?> <span class="workspace-icon"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#<?= $icon ?>"/></svg></span></dt>
                <dd><strong><?= TimeEntry::formatDuration($totals[$key]) ?></strong></dd>
            </div>
        <?php endforeach; ?>
    </dl>

    <section class="workspace-section" aria-labelledby="time-entries">
        <div class="workspace-heading workspace-heading--compact">
            <h2 id="time-entries">Moje wpisy</h2>
            <?php if ($entries !== []): ?><span class="workspace-meta">Liczba wpisów: <?= count($entries) ?></span><?php endif; ?>
        </div>
        <?php if ($entries === []): ?>
            <p class="workspace-card workspace-empty">Brak wpisów. Użyj przycisku „Zaloguj czas”, żeby dodać pierwszy.</p>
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
