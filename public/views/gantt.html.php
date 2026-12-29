<?php
$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$chartUrl = static function (DateTimeImmutable $date, ?string $scale = null) use ($project, $status, $timeline, $escape): string {
    return $escape('/gantt?' . http_build_query([
        'project' => $project->getId(),
        'scale' => $scale ?? $timeline->scale,
        'date' => $date->format('Y-m-d'),
        'status' => $status,
    ]));
};
?>
<main class="workspace-main gantt-page">
    <?php if ($project === null): ?>
        <section class="workspace-card gantt-empty">
            <h2>Brak projektów w harmonogramie</h2>
            <p class="workspace-description">Dodaj projekt, aby zobaczyć jego etapy i zadania na osi czasu.</p>
            <a class="workspace-action" href="/projects/new">Dodaj projekt</a>
        </section>
    <?php else: ?>
        <section class="workspace-card gantt-card" aria-labelledby="gantt-project-title">
            <header class="gantt-summary">
                <div>
                    <span class="project-code">#<?= Project::formatCode($project->code) ?></span>
                    <h2 id="gantt-project-title"><a href="<?= $schedule['projectRow']['url'] ?>"><?= $escape($project->getTitle()) ?></a></h2>
                    <span class="workspace-badge workspace-badge--<?= $project->getState() ?>"><?= $project->getStatusLabel() ?></span>
                </div>
                <div class="gantt-progress">
                    <span>Ukończone zadania <strong><?= $schedule['totals']['done'] ?> z <?= $schedule['totals']['tasks'] ?></strong></span>
                    <?php if ($schedule['totals']['tasks'] > 0): ?>
                        <progress value="<?= $schedule['totals']['done'] ?>" max="<?= $schedule['totals']['tasks'] ?>" aria-label="Ukończone zadania"></progress>
                    <?php endif; ?>
                    <?php if ($schedule['totals']['undated'] > 0): ?>
                        <small class="workspace-meta">Zadania bez dat: <?= $schedule['totals']['undated'] ?></small>
                    <?php endif; ?>
                </div>
            </header>
            <form class="workspace-list-filters gantt-filters" method="get" action="/gantt" aria-label="Filtry harmonogramu">
                <input type="hidden" name="scale" value="<?= $timeline->scale ?>">
                <div class="workspace-field">
                    <label for="gantt-project">Projekt</label>
                    <select id="gantt-project" name="project">
                        <?php foreach ($projects as $id => $option): ?>
                            <option value="<?= $id ?>"<?= $project === $option ? ' selected' : '' ?>><?= $escape($option->getTitle()) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="workspace-field">
                    <label for="gantt-status">Status zadania</label>
                    <select id="gantt-status" name="status">
                        <option value="">Wszystkie statusy</option>
                        <?php foreach (Task::STATUSES as $key => $label): ?>
                            <option value="<?= $key ?>"<?= $status === $key ? ' selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="workspace-filter-actions">
                    <button class="workspace-action workspace-action--secondary" type="submit">Pokaż</button>
                </div>
            </form>

            <div class="gantt-toolbar">
                <nav class="gantt-period" aria-label="Zakres dat">
                    <a class="workspace-action workspace-action--secondary gantt-arrow" href="<?= $chartUrl($timeline->adjacent(-1)) ?>" aria-label="Poprzedni okres"><span aria-hidden="true">‹</span></a>
                    <a class="workspace-action workspace-action--secondary" href="<?= $chartUrl($currentAnchor) ?>">Dziś</a>
                    <a class="workspace-action workspace-action--secondary gantt-arrow" href="<?= $chartUrl($timeline->adjacent(1)) ?>" aria-label="Następny okres"><span aria-hidden="true">›</span></a>
                    <span class="gantt-period-dates"><?= $timeline->start->format('d.m.Y') ?> – <?= $timeline->end->modify('-1 day')->format('d.m.Y') ?></span>
                </nav>
                <form class="gantt-jump" method="get" action="/gantt" aria-label="Przejdź do daty">
                    <input type="hidden" name="project" value="<?= $project->getId() ?>">
                    <input type="hidden" name="scale" value="<?= $timeline->scale ?>">
                    <input type="hidden" name="status" value="<?= $status ?>">
                    <div class="workspace-field">
                        <label for="gantt-date" class="gantt-visually-hidden">Data na osi czasu</label>
                        <input id="gantt-date" type="date" name="date" max="9999-12-31" value="<?= $anchor->format('Y-m-d') ?>" required>
                    </div>
                    <button class="workspace-action workspace-action--secondary" type="submit">Przejdź</button>
                </form>
                <nav class="gantt-scales" aria-label="Skala osi czasu">
                    <?php foreach (GanttTimeline::SCALES as $scale => $label): ?>
                        <a href="<?= $chartUrl($timeline->scale === $scale ? $anchor : $timeline->start, $scale) ?>"<?= $timeline->scale === $scale ? ' aria-current="true"' : '' ?>><?= $label ?></a>
                    <?php endforeach; ?>
                </nav>
            </div>
            <?php
            $ticks = $timeline->ticks($today);
            $todayPosition = $timeline->position($today, center: true);
            $row = $schedule['projectRow'];
            $kind = 'project';
            $groupId = null;
            ?>
            <div class="gantt-scroll workspace-scrollbar" tabindex="0" role="region" aria-label="Oś czasu projektu" data-gantt data-scale="<?= $timeline->scale ?>"<?php if ($todayPosition !== null): ?> data-today-position="<?= $todayPosition ?>"<?php endif; ?>>
                <div class="gantt-grid" style="--gantt-columns: <?= $timeline->columns ?>">
                    <div class="gantt-head">
                        <div class="gantt-label gantt-head-label">Harmonogram</div>
                        <div class="gantt-calendar" aria-hidden="true">
                            <div class="gantt-months">
                                <?php foreach ($timeline->headings() as $month => $count): ?>
                                    <span style="grid-column: span <?= $count ?>"><?= $month ?></span>
                                <?php endforeach; ?>
                            </div>
                            <div class="gantt-ticks">
                                <?php foreach ($ticks as $tick): ?>
                                    <span<?= $tick['current'] ? ' data-current' : '' ?><?= $tick['weekend'] ? ' data-weekend' : '' ?>>
                                        <?php if ($tick['weekday'] !== null): ?><small><?= $tick['weekday'] ?></small><?php endif; ?>
                                        <strong><?= $tick['label'] ?></strong>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="gantt-rows">
                        <div class="gantt-guides" aria-hidden="true">
                            <?php foreach ($ticks as $tick): ?>
                                <span<?= $tick['weekend'] ? ' data-weekend' : '' ?>></span>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($todayPosition !== null): ?>
                            <div class="gantt-today" style="--gantt-today: <?= $todayPosition ?>%" aria-hidden="true"></div>
                        <?php endif; ?>
                        <?php require __DIR__ . '/partials/gantt-row.html.php'; ?>
                        <?php foreach ($schedule['groups'] as $groupId => $group): ?>
                            <?php $row = $group; $kind = 'stage'; ?>
                            <?php require __DIR__ . '/partials/gantt-row.html.php'; ?>
                            <?php if ($group['rows'] !== []): ?>
                                <div id="gantt-stage-<?= $groupId ?>">
                                    <?php foreach ($group['rows'] as $row): ?>
                                        <?php $kind = 'task'; ?>
                                        <?php require __DIR__ . '/partials/gantt-row.html.php'; ?>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <?php if ($status !== '' && $schedule['groups'] === []): ?>
                <p class="gantt-no-results">Brak zadań z wybranym statusem.</p>
            <?php endif; ?>
            <ul class="gantt-legend" aria-label="Legenda">
                <li><span class="gantt-key gantt-key--range" aria-hidden="true"></span> Zakres dat</li>
                <li><span class="gantt-key gantt-key--due" aria-hidden="true"></span> Termin</li>
                <li><span class="gantt-key gantt-key--start" aria-hidden="true"></span> Start</li>
                <li><span class="gantt-key gantt-key--done" aria-hidden="true"></span> Ukończone</li>
                <?php if ($todayPosition !== null): ?><li><span class="gantt-key gantt-key--today" aria-hidden="true"></span> Dziś</li><?php endif; ?>
            </ul>
        </section>
        <script src="<?= $assetUrl('js/workspace-gantt.js') ?>" defer></script>
    <?php endif; ?>
</main>
