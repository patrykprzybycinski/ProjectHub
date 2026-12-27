<main class="home-card auth-card">
    <h1>Rejestracja</h1>

    <?php if ($error !== null): ?>
        <p class="auth-message auth-message--error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form class="auth-form" method="post" action="/register">
        <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
        <div class="auth-field">
            <label for="display-name">Nazwa użytkownika</label>
            <input id="display-name" name="display_name" type="text" autocomplete="name" minlength="2" maxlength="80" value="<?= htmlspecialchars($displayName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" aria-describedby="display-name-hint" required>
            <small id="display-name-hint">Wpisz imię i nazwisko, pod którym zobaczy Cię zespół.</small>
        </div>
        <div class="auth-field">
            <label for="email">Adres e-mail</label>
            <input id="email" name="email" type="email" autocomplete="username" maxlength="254" value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
        </div>

        <div class="auth-field">
            <label for="password">Hasło</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" aria-describedby="password-hint" required>
            <small id="password-hint">Co najmniej 8 znaków.</small>
        </div>

        <div class="auth-field">
            <label for="password-confirmation">Powtórz hasło</label>
            <input id="password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>
        </div>

        <button type="submit">Załóż konto</button>
    </form>

    <p class="auth-footer">Masz już konto? <a href="/login">Zaloguj się</a></p>
</main>
