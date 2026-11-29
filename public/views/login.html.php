<main class="home-card auth-card">
    <h1>Logowanie</h1>

    <?php if ($notice !== null): ?>
        <p class="auth-message auth-message--notice" role="status"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>
    <?php if ($error !== null): ?>
        <p class="auth-message auth-message--error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form class="auth-form" method="post" action="/login">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <div class="auth-field">
            <label for="email">Adres e-mail</label>
            <input id="email" name="email" type="email" autocomplete="username" maxlength="254" value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
        </div>

        <div class="auth-field">
            <label for="password">Hasło</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </div>

        <button type="submit">Zaloguj się</button>
    </form>

    <div class="auth-footer">
        <a href="/forgot-password">Nie pamiętam hasła</a>
        <p>Nie masz konta? <a href="/register">Załóż konto</a></p>
    </div>
</main>
