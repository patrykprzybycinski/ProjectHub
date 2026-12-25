<main>
    <dialog class="workspace-editor workspace-editor--project" aria-labelledby="editor-title" data-workspace-editor<?= $error !== null ? ' data-editor-unsaved' : '' ?> open>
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
                <fieldset class="workspace-fieldset">
                    <legend>Harmonogram</legend>
                    <div class="workspace-form-columns">
                        <div class="workspace-field">
                            <label for="start_date">Rozpoczęcie</label>
                            <input id="start_date" name="start_date" type="date" max="9999-12-31" value="<?= htmlspecialchars($values['start_date'], ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="workspace-field">
                            <label for="due_date">Termin zakończenia</label>
                            <input id="due_date" name="due_date" type="date" max="9999-12-31" value="<?= htmlspecialchars($values['due_date'], ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>
                </fieldset>
                <fieldset class="workspace-fieldset">
                    <legend>Zespół projektu</legend>
                    <div class="workspace-field">
                        <label for="manager_id">Kierownik projektu</label>
                        <select id="manager_id" name="manager_id">
                            <option value="">Bez kierownika</option>
                            <?php foreach ($users as $id => $email): ?>
                                <option value="<?= $id ?>"<?= $values['manager_id'] === (string) $id ? ' selected' : '' ?>><?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <p class="workspace-meta">Wybierz osoby, którym można przypisywać zadania. Kierownik automatycznie należy do zespołu.</p>
                    <div class="workspace-member-options">
                        <?php foreach ($users as $id => $email): ?>
                            <label><input type="checkbox" name="members[]" value="<?= $id ?>"<?= in_array((int) $id, $values['members'], true) ? ' checked' : '' ?>> <?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?></label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <fieldset class="workspace-fieldset">
                    <legend>Etapy projektu</legend>
                    <div class="workspace-form-columns">
                        <?php foreach ($values['stages'] as $position => $name): ?>
                            <div class="workspace-field">
                                <label for="project-stage-<?= $position ?>">Etap <?= $position ?></label>
                                <input id="project-stage-<?= $position ?>" name="stages[<?= $position ?>]" maxlength="80" required value="<?= htmlspecialchars($name, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
            </div>
            <footer class="workspace-editor-actions">
                <a class="workspace-action workspace-action--secondary" href="<?= $projectId === null ? '/projects' : '/projects/' . $projectId ?>" data-editor-cancel>Anuluj</a>
                <button class="workspace-action" type="submit"><?= $projectId === null ? 'Dodaj projekt' : 'Zapisz zmiany' ?></button>
            </footer>
        </form>
    </dialog>
    <?php require __DIR__ . '/workspace-discard.html.php'; ?>
</main>
