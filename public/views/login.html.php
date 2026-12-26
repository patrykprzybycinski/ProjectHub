<?php if ($error === null && $notice === null): ?>
<div class="auth-intro">
    <button class="auth-intro-skip" type="button">Pomiń <span aria-hidden="true">→</span></button>
    <div class="auth-intro-scene" aria-hidden="true">
        <div class="auth-intro-orbit"></div>
        <div class="auth-intro-mark">
            <span class="auth-intro-tile auth-intro-tile--one"></span>
            <span class="auth-intro-tile auth-intro-tile--two"></span>
            <span class="auth-intro-tile auth-intro-tile--three"></span>
            <span class="auth-intro-tile auth-intro-tile--four"></span>
        </div>
    </div>
    <div class="auth-intro-copy">
        <strong>ProjectHub</strong>
        <p>Twoje projekty w jednym miejscu</p>
    </div>
    <div class="auth-intro-progress" aria-hidden="true"><span></span></div>
</div>
<script src="/js/login-intro.js" defer></script>
<?php endif; ?>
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
