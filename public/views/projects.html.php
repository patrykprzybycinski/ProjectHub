<main class="workspace-main">
    <header class="workspace-heading workspace-heading--actions">
        <a class="workspace-action" href="/projects/new"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#plus"/></svg> Nowy projekt</a>
    </header>

    <?php if ($projects === []): ?>
        <p class="workspace-card">Brak projektów. Dodaj pierwszy projekt, aby rozpocząć.</p>
    <?php else: ?>
        <div class="workspace-card workspace-table-card" role="region" aria-label="Lista projektów" tabindex="0">
            <table class="workspace-table">
                <thead>
                    <tr>
                        <th scope="col">Nazwa projektu</th>
                        <th scope="col">Status</th>
                        <th scope="col">Termin</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($projects as $project): ?>
                        <tr>
                            <th scope="row">
                                <a class="workspace-project-link" href="/projects/<?= $project->getId() ?>">
                                    <span class="workspace-icon"><svg class="workspace-glyph" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#folder"/></svg></span>
                                    <span><?= htmlspecialchars($project->getTitle(), ENT_QUOTES, 'UTF-8') ?></span>
                                    <svg class="workspace-glyph workspace-project-chevron" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><use href="/icons/workspace.svg#chevron"/></svg>
                                </a>
                            </th>
                            <td><span class="workspace-badge workspace-badge--<?= $project->getState() ?>"><?= $project->getStatusLabel() ?></span></td>
                            <td class="workspace-meta">
                                <?php if ($project->dueDate !== null): ?>
                                    <time datetime="<?= $project->dueDate ?>"><?= (new DateTimeImmutable($project->dueDate))->format('d.m.Y') ?></time>
                                <?php else: ?>
                                    —
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</main>
