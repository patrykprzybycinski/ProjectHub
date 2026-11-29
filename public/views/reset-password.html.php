<main class="home-card auth-card">
    <h1>Ustaw nowe hasło</h1>

    <?php if ($error !== null): ?>
        <p class="auth-message auth-message--error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <?php if ($nonce !== null): ?>
        <form class="auth-form" method="post" action="/reset-password">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="reset_nonce" value="<?= htmlspecialchars($nonce, ENT_QUOTES, 'UTF-8') ?>">
            <div class="auth-field">
                <label for="password">Nowe hasło</label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" aria-describedby="password-hint" required>
                <small id="password-hint">Co najmniej 8 znaków.</small>
            </div>
            <div class="auth-field">
                <label for="password-confirmation">Powtórz nowe hasło</label>
                <input id="password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
            </div>
            <button type="submit">Zapisz nowe hasło</button>
        </form>
    <?php else: ?>
        <?php if ($error === null): ?>
            <p class="auth-message auth-message--error" role="alert">Link wygasł lub został już użyty.</p>
        <?php endif; ?>
        <p class="auth-footer"><a href="/forgot-password">Poproś o nowy link</a></p>
    <?php endif; ?>

    <p class="auth-footer"><a href="/login">Wróć do logowania</a></p>
</main>
