<div class="workspace-field">
    <label for="filter-project">Projekt</label>
    <select id="filter-project" name="project">
        <option value="">Wszystkie projekty</option>
        <?php foreach ($projectOptions as $id => $title): ?>
            <option value="<?= (int) $id ?>"<?= $selectedProject === (int) $id ? ' selected' : '' ?>><?= htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
        <?php endforeach; ?>
    </select>
</div>
