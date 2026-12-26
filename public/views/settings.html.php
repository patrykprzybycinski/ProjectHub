<main class="workspace-main">
    <section aria-labelledby="settings-appearance">
        <h2 id="settings-appearance">Wygląd</h2>
        <div class="workspace-card workspace-settings-theme">
            <span>Ciemny motyw</span>
            <?php require __DIR__ . '/theme-toggle.html.php'; ?>
        </div>
    </section>

    <section class="workspace-section" aria-labelledby="settings-password">
        <h2 id="settings-password">Zmiana hasła</h2>
        <form class="workspace-card workspace-settings-password" method="post" action="/settings/password">
            <?php if ($passwordChanged): ?>
                <p class="workspace-settings-success" role="status">Hasło zostało zmienione.</p>
            <?php elseif ($error !== null): ?>
                <p class="workspace-form-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>

            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <div class="workspace-field">
                <label for="current-password">Obecne hasło</label>
                <input id="current-password" name="current_password" type="password" autocomplete="current-password" required>
            </div>
            <div class="workspace-form-columns">
                <div class="workspace-field">
                    <label for="new-password">Nowe hasło</label>
                    <input id="new-password" name="password" type="password" autocomplete="new-password" minlength="8" aria-describedby="new-password-hint" required>
                    <small id="new-password-hint" class="workspace-meta">Co najmniej 8 znaków.</small>
                </div>
                <div class="workspace-field">
                    <label for="password-confirmation">Powtórz nowe hasło</label>
                    <input id="password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
                </div>
            </div>
            <button type="submit" class="workspace-action">Zapisz nowe hasło</button>
        </form>
    </section>
</main>
