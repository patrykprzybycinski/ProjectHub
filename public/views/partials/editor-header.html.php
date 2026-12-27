<header class="workspace-editor-header">
    <span class="workspace-icon"><svg class="workspace-glyph" width="18" height="18" aria-hidden="true"><use href="/icons/workspace.svg#<?= $editorIcon ?>"/></svg></span>
    <h1 id="editor-title"><?= htmlspecialchars($editorTitle ?? $pageTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></h1>
    <a class="workspace-editor-close" href="<?= htmlspecialchars($returnUrl, ENT_QUOTES, 'UTF-8') ?>" data-editor-cancel aria-label="Zamknij formularz">×</a>
</header>
