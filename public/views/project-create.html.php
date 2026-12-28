<?php
$editorIcon = 'folder';
$submitLabel = $projectId === null ? 'Dodaj projekt' : 'Zapisz zmiany';
$destructiveAction = false;
?>
    <dialog class="workspace-editor workspace-editor--project" aria-labelledby="editor-title" data-workspace-editor<?= $error !== null ? ' data-editor-unsaved' : '' ?> open>
        <form method="post" action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>">
            <?php require __DIR__ . '/partials/editor-header.html.php'; ?>
            <div class="workspace-editor-body">
                <?php if ($error !== null): ?>
                    <p class="workspace-form-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <?php endif; ?>
                <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
                <fieldset class="workspace-fieldset">
                    <legend>Dane projektu</legend>
                    <div class="workspace-form-columns">
                        <div class="workspace-field">
                            <label for="title">Nazwa projektu</label>
                            <input id="title" name="title" type="text" maxlength="150" required autofocus value="<?= htmlspecialchars($values['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        </div>
                        <div class="workspace-field">
                            <label for="client">Klient <span>opcjonalnie</span></label>
                            <input id="client" name="client" type="text" maxlength="150" value="<?= htmlspecialchars($values['client'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                        </div>
                    </div>
                    <div class="workspace-form-columns">
                        <div class="workspace-field">
                            <label for="status">Status</label>
                            <select id="status" name="status" required>
                                <?php foreach (Project::STATUSES as $value => $label): ?>
                                    <option value="<?= $value ?>"<?= $values['status'] === $value ? ' selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="workspace-field">
                            <label for="priority">Priorytet</label>
                            <select id="priority" name="priority" required>
                                <?php foreach (Project::PRIORITIES as $value => $label): ?>
                                    <option value="<?= $value ?>"<?= $values['priority'] === $value ? ' selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="workspace-field">
                        <label for="project-code">Kod projektu</label>
                        <input id="project-code" name="code" type="text" inputmode="numeric" pattern="(?!00000$)(?:[0-9]{5}|[1-9][0-9]{5})" maxlength="6" value="<?= htmlspecialchars($values['code'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" aria-describedby="project-code-help" required>
                        <small class="workspace-meta" id="project-code-help">Kod można zmienić. Wpisz wolny numer, np. 00042.</small>
                    </div>
                    <div class="workspace-field">
                        <label for="description">Cel i opis projektu <span>opcjonalnie</span></label>
                        <textarea id="description" name="description" rows="3"><?= htmlspecialchars($values['description'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></textarea>
                    </div>
                </fieldset>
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
                        <?php if ($managerLocked): ?>
                            <input id="manager_id" value="<?= htmlspecialchars($users[(int) $values['manager_id']] ?? '', ENT_QUOTES, 'UTF-8') ?>" readonly>
                        <?php else: ?>
                            <select id="manager_id" name="manager_id">
                                <option value="">Bez kierownika</option>
                                <?php foreach ($users as $id => $name): ?>
                                    <option value="<?= $id ?>"<?= $values['manager_id'] === (string) $id ? ' selected' : '' ?>><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>
                    <p class="workspace-meta">Wybierz osoby, którym można przypisywać zadania. Kierownik automatycznie należy do zespołu.</p>
                    <div class="workspace-member-options">
                        <?php foreach ($users as $id => $name): ?>
                            <label><input type="checkbox" name="members[]" value="<?= $id ?>"<?= in_array((int) $id, $values['members'], true) ? ' checked' : '' ?>> <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></label>
                        <?php endforeach; ?>
                    </div>
                </fieldset>
                <fieldset class="workspace-fieldset">
                    <legend>Etapy projektu</legend>
                    <?php $stageCount = count($values['stages']); ?>
                    <div class="workspace-field" hidden>
                        <label for="project-stage-count">Liczba etapów</label>
                        <select id="project-stage-count" name="stage_count" disabled>
                            <?php for ($count = 1; $count <= Project::MAX_STAGES; $count++): ?>
                                <option value="<?= $count ?>"<?= $count === $stageCount ? ' selected' : '' ?>><?= $count ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                    <?php for ($position = 1; $position <= Project::MAX_STAGES; $position++): ?>
                        <?php $inactive = $position > $stageCount; ?>
                        <div class="project-stage-fields" data-project-stage="<?= $position ?>"<?= $inactive ? ' hidden' : '' ?>>
                            <div class="workspace-field">
                                <label for="project-stage-<?= $position ?>">Nazwa etapu <?= $position ?></label>
                                <input id="project-stage-<?= $position ?>" name="stages[<?= $position ?>]" maxlength="80" required<?= $inactive ? ' disabled' : '' ?> value="<?= htmlspecialchars($values['stages'][$position]['name'] ?? Project::DEFAULT_STAGES[$position] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                            </div>
                            <div class="workspace-field">
                                <label for="project-stage-date-<?= $position ?>">Termin etapu <?= $position ?></label>
                                <input id="project-stage-date-<?= $position ?>" name="stage_dates[<?= $position ?>]" type="date" max="9999-12-31"<?= $inactive ? ' disabled' : '' ?> value="<?= htmlspecialchars($values['stages'][$position]['dueDate'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                            </div>
                        </div>
                    <?php endfor; ?>
                </fieldset>
            </div>
            <?php require __DIR__ . '/partials/editor-actions.html.php'; ?>
        </form>
    </dialog>
    <script src="<?= $assetUrl('js/project-stages.js') ?>" defer></script>
    <?php require __DIR__ . '/workspace-discard.html.php'; ?>
