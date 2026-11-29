    <main class="home-card">
        <h1>Strona główna</h1>
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="/dashboard">Przejdź do panelu</a>
        <?php else: ?>
            <p><a href="/login">Zaloguj się</a> <a href="/register">Załóż konto</a></p>
        <?php endif; ?>
    </main>
