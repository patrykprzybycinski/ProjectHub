<?php
$editorIcon = 'check-circle';
$submitLabel = $taskId === null ? 'Dodaj zadanie' : 'Zapisz zmiany';
$destructiveAction = false;
?>
<main>
    <dialog class="workspace-editor" aria-labelledby="editor-title" data-workspace-editor<?= $error !== null ? ' data-editor-unsaved' : '' ?> open>
        <form method="post" action="<?= $taskId === null ? '/tasks' : '/tasks/' . $taskId . '/update' ?><?= $fromBoard ? '?from_board=1' : (($_GET['scope'] ?? null) === 'all' ? '?scope=all' : '') ?>" data-task-project-form>
            <?php require __DIR__ . '/partials/editor-header.html.php'; ?>
            <div class="workspace-editor-body">
                <?php if ($error !== null): ?>
                    <p class="workspace-form-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <?php endif; ?>
                <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
                <div class="workspace-field">
                    <label for="title">Tytuł zadania</label>
                    <input id="title" name="title" type="text" maxlength="150" required autofocus value="<?= htmlspecialchars($values['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                </div>
                <div class="workspace-field">
                    <label for="project_id">Projekt <span>opcjonalnie</span></label>
                    <select id="project_id" name="project_id">
                        <option value="">Bez projektu</option>
                        <?php foreach ($projects as $project): ?>
                            <option value="<?= $project->getId() ?>"<?= $values['project_id'] === (string) $project->getId() ? ' selected' : '' ?>><?= htmlspecialchars($project->getTitle(), ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="workspace-form-columns">
                    <?php foreach (['stage' => ['Etap', 'Pierwszy etap projektu', 'stages'], 'assignee_id' => ['Osoba odpowiedzialna', 'Bez przypisania', 'members']] as $field => [$label, $placeholder, $optionKey]): ?>
                        <div class="workspace-field">
                            <label for="<?= $field ?>"><?= $label ?></label>
                            <select id="<?= $field ?>" name="<?= $field ?>" data-project-options>
                                <option value=""><?= $placeholder ?></option>
                                <?php foreach ($projects as $project): ?>
                                    <?php $id = $project->getId(); ?>
                                    <?php if (!empty($taskOptions[$id][$optionKey])): ?>
                                        <optgroup label="<?= htmlspecialchars($project->getTitle(), ENT_QUOTES, 'UTF-8') ?>" data-project-id="<?= $id ?>">
                                            <?php foreach ($taskOptions[$id][$optionKey] as $optionId => $name): ?>
                                                <option value="<?= $optionId ?>"<?= $values['project_id'] === (string) $id && $values[$field] === (string) $optionId ? ' selected' : '' ?>><?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="workspace-form-columns">
                    <div class="workspace-field">
                        <label for="status">Status</label>
                        <select id="status" name="status" required>
                            <?php foreach (Task::STATUSES as $value => $label): ?>
                                <option value="<?= $value ?>"<?= $values['status'] === $value ? ' selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="workspace-field">
                        <label for="due_date">Termin <span>opcjonalnie</span></label>
                        <input id="due_date" name="due_date" type="date" min="0001-01-01" max="9999-12-31" value="<?= htmlspecialchars($values['due_date'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                    </div>
                </div>
            </div>
            <?php require __DIR__ . '/partials/editor-actions.html.php'; ?>
        </form>
    </dialog>
    <script src="/js/task-project-options.js" defer></script>
    <?php require __DIR__ . '/workspace-discard.html.php'; ?>
</main>
