<div class="workspace-field">
    <label for="worked-on">Data pracy</label>
    <input id="worked-on" type="date" name="worked_on" max="<?= $today ?>" value="<?= $escape($values['worked_on']) ?>" required>
</div>
<div class="workspace-form-columns workspace-time-fields">
    <div class="workspace-field">
        <label for="entry-hours">Godziny</label>
        <input id="entry-hours" name="hours" type="number" min="0" max="24" value="<?= $escape($values['hours']) ?>" required<?= isset($focusHours) ? ' autofocus' : '' ?>>
    </div>
    <div class="workspace-field">
        <label for="entry-minutes">Minuty</label>
        <input id="entry-minutes" name="minutes" type="number" min="0" max="59" value="<?= $escape($values['minutes']) ?>" required>
    </div>
</div>
<div class="workspace-field">
    <label for="entry-description">Opis pracy</label>
    <textarea id="entry-description" name="description" rows="3" maxlength="2000" required><?= $escape($values['description']) ?></textarea>
</div>
