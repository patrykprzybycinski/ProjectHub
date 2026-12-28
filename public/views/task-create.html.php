<?php
$editorIcon = 'check-circle';
$submitLabel = $taskId === null ? 'Dodaj zadanie' : 'Zapisz zmiany';
$destructiveAction = false;
$escape = static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
    <dialog class="workspace-editor workspace-editor--task" aria-labelledby="editor-title" data-workspace-editor<?= $error !== null ? ' data-editor-unsaved' : '' ?> open>
        <form method="post" action="<?= $action ?>"<?= $board === null ? ' data-task-project-form' : '' ?>>
            <?php require __DIR__ . '/partials/editor-header.html.php'; ?>
            <div class="workspace-editor-body">
                <?php if ($error !== null): ?>
                    <p class="workspace-form-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></p>
                <?php endif; ?>
                <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
                <?php if ($board !== null): ?>
                    <p class="workspace-meta"><?= htmlspecialchars($board['projectTitle'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($board['stageName'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
                <div class="workspace-field">
                    <label for="title">Tytuł zadania</label>
                    <input id="title" name="title" type="text" maxlength="150" required autofocus value="<?= htmlspecialchars($values['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>">
                </div>
                <div class="workspace-field">
                    <label for="task-description">Opis zadania <span>opcjonalnie</span></label>
                    <textarea id="task-description" name="description" maxlength="4000" rows="3"><?= $escape($values['description']) ?></textarea>
                </div>
                <?php if ($board === null): ?>
                    <div class="workspace-form-columns">
                        <div class="workspace-field">
                            <label for="project_id">Projekt<?php if ($canDetachTask): ?> <span>opcjonalnie</span><?php endif; ?></label>
                            <select id="project_id" name="project_id">
                                <?php if ($canDetachTask): ?><option value="">Bez projektu</option><?php endif; ?>
                                <?php foreach ($projects as $project): ?>
                                    <option value="<?= $project->getId() ?>"<?= $values['project_id'] === (string) $project->getId() ? ' selected' : '' ?>><?= $escape($project->getTitle()) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="workspace-field">
                            <label for="stage">Etap</label>
                            <select id="stage" name="stage" data-project-options>
                                <option value="">Pierwszy etap projektu</option>
                                <?php foreach ($projects as $project): ?>
                                    <?php $id = $project->getId(); ?>
                                    <?php if (!empty($taskOptions[$id]['stages'])): ?>
                                        <optgroup label="<?= $escape($project->getTitle()) ?>" data-project-id="<?= $id ?>">
                                            <?php foreach ($taskOptions[$id]['stages'] as $optionId => $name): ?>
                                                <option value="<?= $optionId ?>"<?= $values['project_id'] === (string) $id && $values['stage'] === (string) $optionId ? ' selected' : '' ?>><?= $escape($name) ?></option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                <?php endif; ?>
                <fieldset class="workspace-fieldset">
                    <legend>Zespół zadania</legend>
                    <?php if ($board !== null): ?>
                        <?php $memberGroups = [$board['projectId'] => $boardMembers]; ?>
                    <?php else: ?>
                        <?php $memberGroups = array_map(static fn (array $options): array => $options['members'] ?? [], $taskOptions); ?>
                        <p class="workspace-meta" data-task-team-no-project<?= isset($memberGroups[$values['project_id']]) ? ' hidden' : '' ?>><?= $values['project_id'] === '' ? 'Wybierz projekt, aby zobaczyć jego zespół.' : 'Brak osób w zespole projektu.' ?></p>
                    <?php endif; ?>
                    <?php foreach ($memberGroups as $projectId => $members): ?>
                        <?php $selectedProject = $board !== null || $values['project_id'] === (string) $projectId; ?>
                        <div<?= $board === null ? ' data-task-team="' . (int) $projectId . '"' : '' ?><?= $selectedProject ? '' : ' hidden' ?>>
                            <?php if ($members === []): ?>
                                <p class="workspace-meta">Brak osób w zespole projektu.</p>
                            <?php else: ?>
                                <div class="workspace-member-options">
                                    <?php foreach ($members as $id => $name): ?>
                                        <label><input type="checkbox" name="assignees[]" value="<?= (int) $id ?>"<?= $selectedProject && in_array((int) $id, $values['assignees'], true) ? ' checked' : '' ?><?= $selectedProject ? '' : ' disabled' ?>> <?= $escape($name) ?></label>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </fieldset>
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
                        <label for="priority">Priorytet</label>
                        <select id="priority" name="priority" required>
                            <?php foreach (Task::PRIORITIES as $value => $label): ?>
                                <option value="<?= $value ?>"<?= $values['priority'] === $value ? ' selected' : '' ?>><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <fieldset class="workspace-fieldset">
                    <legend>Harmonogram</legend>
                    <div class="workspace-form-columns">
                        <div class="workspace-field">
                            <label for="start_date">Termin rozpoczęcia <span>opcjonalnie</span></label>
                            <input id="start_date" name="start_date" type="date" min="0001-01-01" max="9999-12-31" value="<?= $escape($values['start_date']) ?>">
                        </div>
                        <div class="workspace-field">
                            <label for="due_date">Termin zakończenia <span>opcjonalnie</span></label>
                            <input id="due_date" name="due_date" type="date" min="0001-01-01" max="9999-12-31" value="<?= $escape($values['due_date']) ?>">
                        </div>
                        <div class="workspace-field">
                            <label for="estimate_hours">Estymacja godzin <span>opcjonalnie</span></label>
                            <input id="estimate_hours" name="estimate_hours" type="text" inputmode="decimal" maxlength="7" value="<?= $escape($values['estimate_hours']) ?>" placeholder="np. 2,5">
                        </div>
                    </div>
                </fieldset>
            </div>
            <?php require __DIR__ . '/partials/editor-actions.html.php'; ?>
        </form>
    </dialog>
    <?php if ($board === null): ?>
        <script src="<?= $assetUrl('js/task-project-options.js') ?>" defer></script>
    <?php endif; ?>
    <?php require __DIR__ . '/workspace-discard.html.php'; ?>
