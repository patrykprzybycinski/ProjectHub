<?php
$editorIcon = $deleting ? 'trash' : 'clock';
$returnUrl = '/time';
$submitLabel = $deleting ? 'Usuń wpis' : 'Zapisz wpis';
$destructiveAction = $deleting;
$action = $entryId === null ? '/time' : '/time/' . $entryId . ($deleting ? '/delete' : '/update');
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
                    <div class="workspace-field">
                        <label for="worked-on">Data pracy</label>
                        <input id="worked-on" type="date" name="worked_on" max="<?= $today ?>" value="<?= $escape($values['worked_on']) ?>" required>
                    </div>
                    <div class="workspace-form-columns">
                        <div class="workspace-field">
                            <label for="entry-hours">Godziny</label>
                            <input id="entry-hours" name="hours" type="number" min="0" max="24" value="<?= $escape($values['hours']) ?>" required autofocus>
                        </div>
                        <div class="workspace-field">
                            <label for="entry-minutes">Minuty</label>
                            <input id="entry-minutes" name="minutes" type="number" min="0" max="59" value="<?= $escape($values['minutes']) ?>" required>
                        </div>
                    </div>
                    <div class="workspace-field">
                        <label for="entry-description">Co zostało zrobione?</label>
                        <textarea id="entry-description" name="description" rows="4" maxlength="2000" required><?= $escape($values['description']) ?></textarea>
                    </div>
                <?php endif; ?>
            </div>
            <?php require __DIR__ . '/partials/editor-actions.html.php'; ?>
        </form>
    </dialog>
    <?php require __DIR__ . '/workspace-discard.html.php'; ?>
</main>
