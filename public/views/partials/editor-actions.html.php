<footer class="workspace-editor-actions">
    <a class="workspace-action workspace-action--secondary" href="<?= htmlspecialchars($returnUrl, ENT_QUOTES, 'UTF-8') ?>" data-editor-cancel<?= $destructiveAction ? ' autofocus' : '' ?>>Anuluj</a>
    <button class="workspace-action<?= $destructiveAction ? ' workspace-action--danger' : '' ?>" type="submit"><?= htmlspecialchars($submitLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></button>
</footer>
