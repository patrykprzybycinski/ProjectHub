<?php
$plot = $timeline->plot($row['start'], $row['due']);
$dates = match (true) {
    $row['start'] !== null && $row['due'] !== null => $row['start']->format('d.m.Y') . ' – ' . $row['due']->format('d.m.Y'),
    $row['due'] !== null => 'Termin ' . $row['due']->format('d.m.Y'),
    $row['start'] !== null => 'Start ' . $row['start']->format('d.m.Y'),
    default => 'Bez dat',
};
$description = $row['title'] . ' · ' . $dates . ' · ' . $row['meta'];
?>
<div class="gantt-row" data-kind="<?= $kind ?>" data-state="<?= $row['state'] ?>">
    <div class="gantt-label">
        <?php if ($kind === 'stage' && $row['rows'] !== []): ?>
            <button type="button" class="gantt-toggle" data-gantt-toggle aria-expanded="true" aria-controls="gantt-stage-<?= $groupId ?>" aria-label="Zadania etapu <?= $escape($row['title']) ?>" hidden>
                <svg class="workspace-glyph" aria-hidden="true"><use href="<?= $assetUrl('icons/workspace.svg') ?>#chevron"/></svg>
            </button>
        <?php endif; ?>
        <div class="gantt-row-copy">
            <a href="<?= $row['url'] ?>" title="<?= $escape($description) ?>"><?= $escape($row['title']) ?></a>
            <span class="gantt-row-meta" title="<?= $escape($row['assignees'] ?? $row['meta']) ?>">
                <?= $escape($row['meta']) ?> · <?= $dates ?>
            </span>
        </div>
    </div>
    <div class="gantt-track">
        <?php if ($plot !== null): ?>
            <a class="gantt-mark" href="<?= $row['url'] ?>" data-shape="<?= $plot['shape'] ?>" tabindex="-1"
               <?= !empty($plot['continuesBefore']) ? ' data-clipped-before' : '' ?><?= !empty($plot['continuesAfter']) ? ' data-clipped-after' : '' ?>
               style="--gantt-left: <?= $plot['left'] ?>%; --gantt-width: <?= $plot['width'] ?>%"
               aria-label="<?= $escape($description) ?>" title="<?= $escape($description . (isset($row['assignees']) ? ' · ' . $row['assignees'] : '')) ?>">
                <?php if ($plot['shape'] === 'bar'): ?>
                    <?php if (isset($row['progress'])): ?><span class="gantt-fill" style="width: <?= $row['progress'] ?>%" aria-hidden="true"></span><?php endif; ?>
                    <span class="gantt-mark-label" aria-hidden="true"><?= $escape($row['title']) ?></span>
                <?php endif; ?>
            </a>
        <?php endif; ?>
    </div>
</div>
