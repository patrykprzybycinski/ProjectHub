<main>
    <dialog class="workspace-editor" aria-labelledby="editor-title" data-workspace-editor<?= $error !== null ? ' data-editor-unsaved' : '' ?> open>
        <form method="post" action="<?= $projectId === null ? '/projects' : '/projects/' . $projectId . '/update' ?>">
            <header class="workspace-editor-header">
                <span class="workspace-icon"><svg class="workspace-glyph" width="18" height="18" aria-hidden="true"><use href="/icons/workspace.svg#folder"/></svg></span>
                <h1 id="editor-title"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
                <a class="workspace-editor-close" href="<?= $projectId === null ? '/projects' : '/projects/' . $projectId ?>" data-editor-cancel aria-label="Zamknij formularz">×</a>
            </header>
            <div class="workspace-editor-body">
                <?php if ($error !== null): ?>
                    <p class="workspace-form-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <?php endif; ?>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <div class="workspace-field">
                    <label for="title">Nazwa projektu</label>
                    <input id="title" name="title" type="text" maxlength="150" required autofocus value="<?= htmlspecialchars($values['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                </div>
                <div class="workspace-field">
                    <label for="status">Status</label>
                    <select id="status" name="status" required>
                        <?php foreach (Project::STATUSES as $value => $label): ?>
                            <option value="<?= $value ?>"<?= $values['status'] === $value ? ' selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="workspace-field">
                    <label for="description">Opis <span>opcjonalnie</span></label>
                    <textarea id="description" name="description" rows="4"><?= htmlspecialchars($values['description'] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                </div>
            </div>
            <footer class="workspace-editor-actions">
                <a class="workspace-action workspace-action--secondary" href="<?= $projectId === null ? '/projects' : '/projects/' . $projectId ?>" data-editor-cancel>Anuluj</a>
                <button class="workspace-action" type="submit"><?= $projectId === null ? 'Dodaj projekt' : 'Zapisz zmiany' ?></button>
            </footer>
        </form>
    </dialog>
    <?php require __DIR__ . '/workspace-discard.html.php'; ?>
</main>
