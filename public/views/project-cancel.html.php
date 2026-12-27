<?php
$editorIcon = 'folder';
$editorTitle = 'Anulować projekt?';
$returnUrl = '/projects';
$submitLabel = 'Anuluj projekt';
$destructiveAction = true;
?>
    <dialog class="workspace-editor workspace-editor--confirm" aria-labelledby="editor-title" aria-describedby="cancel-project-note" data-workspace-editor open>
        <form method="post" action="/projects/<?= $project->getId() ?>/cancel">
            <?php require __DIR__ . '/partials/editor-header.html.php'; ?>
            <div class="workspace-editor-body">
                <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
                <p id="cancel-project-note">Projekt <strong><?= htmlspecialchars($project->getTitle(), ENT_QUOTES, 'UTF-8') ?></strong> otrzyma status „Anulowany”. Jego zadania pozostaną dostępne.</p>
            </div>
            <footer class="workspace-editor-actions">
                <a class="workspace-action workspace-action--secondary" href="/projects" data-editor-cancel autofocus>Wróć do projektów</a>
                <button class="workspace-action workspace-action--danger" type="submit"><?= $submitLabel ?></button>
            </footer>
        </form>
    </dialog>
    <?php require __DIR__ . '/workspace-discard.html.php'; ?>
