<main class="home-card auth-card">
    <h1>Odzyskaj dostęp</h1>

    <?php if ($requested): ?>
        <p class="auth-message auth-message--notice" role="status">Jeśli konto istnieje, otrzymasz e-mail z linkiem do ustawienia nowego hasła.</p>
    <?php endif; ?>
    <?php if ($error !== null): ?>
        <p class="auth-message auth-message--error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form class="auth-form" method="post" action="/forgot-password">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <div class="auth-field">
            <label for="email">Adres e-mail konta</label>
            <input id="email" name="email" type="email" autocomplete="username" maxlength="254" value="<?= htmlspecialchars($email, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" required>
        </div>
        <button type="submit">Wyślij link</button>
    </form>

    <p class="auth-footer"><a href="/login">Wróć do logowania</a></p>
</main>
