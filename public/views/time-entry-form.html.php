<?php
$editorIcon = $deleting ? 'trash' : 'clock';
$submitLabel = $deleting ? 'Usuń wpis' : 'Zapisz wpis';
$destructiveAction = $deleting;
$focusHours = true;
$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<main>
    <dialog class="workspace-editor<?= $deleting ? ' workspace-editor--confirm' : '' ?>" aria-labelledby="editor-title"<?= $deleting ? ' aria-describedby="time-delete-note"' : '' ?> data-workspace-editor<?= $error !== null ? ' data-editor-unsaved' : '' ?> open>
        <form method="post" action="<?= $action ?>">
            <?php require __DIR__ . '/partials/editor-header.html.php'; ?>
            <div class="workspace-editor-body">
                <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
                <?php if ($deleting): ?>
                    <p id="time-delete-note">Wpis z <?= (new DateTimeImmutable($values['worked_on']))->format('d.m.Y') ?> zniknie z listy i podsumowań.</p>
                    <p class="workspace-time-description"><?= $escape($values['description']) ?></p>
                <?php else: ?>
                    <?php if ($error !== null): ?>
                        <p class="workspace-form-error" role="alert"><?= $escape($error) ?></p>
                    <?php endif; ?>
                    <?php require __DIR__ . '/partials/time-entry-fields.html.php'; ?>
                <?php endif; ?>
            </div>
            <?php require __DIR__ . '/partials/editor-actions.html.php'; ?>
        </form>
    </dialog>
    <?php require __DIR__ . '/workspace-discard.html.php'; ?>
</main>
