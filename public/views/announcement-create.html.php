<?php
$editorIcon = 'megaphone';
$editorTitle = 'Nowe ogłoszenie';
$returnUrl = '/dashboard#announcements';
$submitLabel = 'Opublikuj';
$destructiveAction = false;
$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<dialog class="workspace-editor workspace-editor--task" aria-labelledby="editor-title" data-workspace-editor<?= $announcementError !== null ? ' data-editor-unsaved' : '' ?> open>
    <form method="post" action="/dashboard/announcements" data-announcement-form>
        <?php require __DIR__ . '/partials/editor-header.html.php'; ?>
        <div class="workspace-editor-body">
            <?php if ($announcementError !== null): ?>
                <p class="workspace-form-error" role="alert"><?= $escape($announcementError) ?></p>
            <?php endif; ?>
            <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
            <input type="hidden" name="formatting" value="<?= $escape(json_encode($announcementFormatting, JSON_THROW_ON_ERROR)) ?>">
            <div class="workspace-field">
                <label for="announcement-title">Tytuł</label>
                <input id="announcement-title" name="title" maxlength="120" value="<?= $escape($announcementTitle) ?>" required autofocus>
            </div>
            <div class="workspace-field">
                <label for="announcement-font">Czcionka treści</label>
                <select id="announcement-font" name="font">
                    <?php foreach ($announcementFonts as $key => $label): ?>
                        <option value="<?= $key ?>"<?= $key === $announcementFont ? ' selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="workspace-field">
                <label id="announcement-message-label" for="announcement-message">Treść ogłoszenia</label>
                <textarea id="announcement-message" name="message" rows="5" maxlength="2000" required><?= $escape($announcementMessage) ?></textarea>
                <div class="announcement-rich-editor" data-announcement-editor hidden>
                    <div class="announcement-toolbar" role="group" aria-label="Formatowanie treści">
                        <button class="workspace-action workspace-action--secondary" type="button" data-format="bold" aria-label="Pogrubienie" aria-pressed="false" title="Pogrubienie (Ctrl+B)"><strong>B</strong></button>
                        <button class="workspace-action workspace-action--secondary" type="button" data-format="italic" aria-label="Kursywa" aria-pressed="false" title="Kursywa (Ctrl+I)"><em>I</em></button>
                    </div>
                    <div class="announcement-editable workspace-scrollbar" contenteditable="true" role="textbox" aria-multiline="true" aria-required="true" aria-labelledby="announcement-message-label" aria-describedby="announcement-count" data-announcement-content></div>
                    <small id="announcement-count" class="workspace-meta"></small>
                </div>
            </div>
        </div>
        <?php require __DIR__ . '/partials/editor-actions.html.php'; ?>
    </form>
</dialog>
<script src="<?= $assetUrl('js/announcement-editor.js') ?>" defer></script>
<?php require __DIR__ . '/workspace-discard.html.php'; ?>
