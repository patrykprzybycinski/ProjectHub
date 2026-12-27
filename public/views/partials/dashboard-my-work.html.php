<div class="dashboard-work-content" data-dashboard-work-content>
    <?php if ($myWork['open'] === 0): ?>
        <p>Nie masz otwartych zadań.</p>
    <?php else: ?>
        <div class="dashboard-work-summary">
            <p><strong>Zadania do zrobienia: <?= $myWork['open'] ?></strong> · Z terminem na dziś: <?= $myWork['dueToday'] ?></p>
            <a class="workspace-action workspace-action--secondary" href="/tasks">Moje zadania</a>
        </div>
        <ul class="dashboard-work-tasks" aria-label="Przypisane zadania do zrobienia">
            <?php foreach ($myWork['items'] as $item): ?>
                <li>
                    <a href="/tasks/<?= (int) $item['id'] ?>">
                        <strong><?= htmlspecialchars($item['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
                        <?php if ($item['due_date'] === null): ?>
                            <span class="workspace-meta">Bez terminu</span>
                        <?php else: ?>
                            <?php $due = new DateTimeImmutable($item['due_date'], $today->getTimezone()); ?>
                            <time class="workspace-meta" datetime="<?= $due->format('Y-m-d') ?>"><?= $due == $today ? 'Dziś' : $due->format('d.m.Y') ?></time>
                        <?php endif; ?>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
