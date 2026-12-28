<?php
$settingsLinks = [
    'profile' => ['/settings?section=profile', 'Profil', 'user'],
    'appearance' => ['/settings', 'Wygląd', 'sun'],
    'notifications' => ['/settings?section=notifications', 'Powiadomienia', 'bell'],
    'security' => ['/settings?section=security', 'Bezpieczeństwo', 'shield'],
];
?>
<main class="workspace-main">
    <div class="workspace-settings-layout">
        <nav class="workspace-card workspace-settings-nav" aria-label="Sekcje ustawień">
            <?php foreach ($settingsLinks as $key => [$url, $label, $icon]): ?>
                <a href="<?= $url ?>"<?= $settingsSection === $key ? ' aria-current="page"' : '' ?>>
                    <svg class="workspace-glyph" aria-hidden="true"><use href="<?= $assetUrl('icons/workspace.svg') ?>#<?= $icon ?>"/></svg>
                    <span><?= $label ?></span>
                    <svg class="workspace-glyph workspace-settings-chevron" aria-hidden="true"><use href="<?= $assetUrl('icons/workspace.svg') ?>#chevron"/></svg>
                </a>
            <?php endforeach; ?>
        </nav>

        <?php if ($settingsSection === 'profile'): ?>
            <?php
            $profileLabel = $_SESSION['user_display_label'];
            $profileInitials = '';
            foreach (array_slice(preg_split('/\s+/u', $profileLabel), 0, 2) as $word) {
                if (preg_match('/\p{L}/u', $word, $letter) === 1) {
                    $profileInitials .= $letter[0];
                }
            }
            ?>
            <section class="workspace-settings-content" aria-labelledby="settings-profile">
                <h2 id="settings-profile">Profil</h2>
                <form class="workspace-card workspace-settings-profile" method="post" action="/settings/profile">
                    <div class="workspace-settings-profile-heading">
                        <span class="workspace-settings-avatar" aria-hidden="true"><?= htmlspecialchars($profileInitials, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                        <div>
                            <strong><?= htmlspecialchars($profileLabel, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
                            <span class="workspace-meta"><?= htmlspecialchars($settings['email'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="workspace-meta"><?= $_SESSION['user_role'] === WorkspaceAccess::ADMIN ? 'Administrator' : 'Użytkownik' ?></span>
                        </div>
                    </div>
                    <?php if ($error !== null): ?>
                        <p class="workspace-form-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
                    <div class="workspace-field">
                        <label for="display-name">Nazwa wyświetlana</label>
                        <input id="display-name" name="display_name" value="<?= htmlspecialchars($displayName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>" maxlength="80" autocomplete="nickname" aria-describedby="display-name-hint">
                        <small id="display-name-hint" class="workspace-meta">Ta nazwa pojawi się w pasku bocznym, projektach i zadaniach. Przy pustej nazwie wyświetli się numer użytkownika.</small>
                    </div>
                    <div class="workspace-field">
                        <label for="profile-email">Adres e-mail</label>
                        <input id="profile-email" type="email" value="<?= htmlspecialchars($settings['email'], ENT_QUOTES, 'UTF-8') ?>" autocomplete="email" readonly>
                    </div>
                    <button class="workspace-action" type="submit">Zapisz profil</button>
                </form>
            </section>
        <?php elseif ($settingsSection === 'appearance'): ?>
            <section class="workspace-settings-content" aria-labelledby="settings-appearance">
                <h2 id="settings-appearance">Wygląd</h2>
                <div class="workspace-card workspace-settings-theme">
                    <span>Ciemny motyw</span>
                    <?php require __DIR__ . '/theme-toggle.html.php'; ?>
                </div>
            </section>
        <?php elseif ($settingsSection === 'notifications'): ?>
            <section class="workspace-settings-content" aria-labelledby="settings-notifications">
                <h2 id="settings-notifications">Powiadomienia</h2>
                <form class="workspace-card workspace-settings-notifications" method="post" action="/settings/notifications">
                    <p class="workspace-settings-note">Wybierz informacje, które chcesz widzieć poniżej w aplikacji.</p>
                    <?php if ($error !== null): ?>
                        <p class="workspace-form-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                    <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
                    <div class="workspace-settings-choices">
                        <label class="workspace-settings-choice">
                            <span><strong>Moje zadania</strong><small>Aktualne zadania przypisane do Ciebie.</small></span>
                            <input type="checkbox" name="notify_tasks" value="1"<?= $settings['notify_tasks'] ? ' checked' : '' ?>>
                        </label>
                        <label class="workspace-settings-choice">
                            <span><strong>Zbliżające się terminy</strong><small>Twoje zadania z terminem w ciągu 7 dni.</small></span>
                            <input type="checkbox" name="notify_deadlines" value="1"<?= $settings['notify_deadlines'] ? ' checked' : '' ?>>
                        </label>
                        <label class="workspace-settings-choice">
                            <span><strong>Ogłoszenia</strong><small>Najnowsze wiadomości na panelu głównym.</small></span>
                            <input type="checkbox" name="notify_announcements" value="1"<?= $settings['notify_announcements'] ? ' checked' : '' ?>>
                        </label>
                    </div>
                    <button class="workspace-action" type="submit">Zapisz powiadomienia</button>
                </form>
                <div class="workspace-settings-feed">
                    <h3>Aktualności dla Ciebie</h3>
                    <?php if (!$settings['notify_tasks'] && !$settings['notify_deadlines'] && !$settings['notify_announcements']): ?>
                        <p class="workspace-card workspace-empty">Włącz przynajmniej jeden rodzaj powiadomień.</p>
                    <?php elseif ($notifications['tasks'] === [] && $notifications['deadlines'] === [] && $notifications['announcements'] === []): ?>
                        <p class="workspace-card workspace-empty">Nie ma teraz informacji z wybranych obszarów.</p>
                    <?php endif; ?>
                    <?php if ($notifications['tasks'] !== []): ?>
                        <div class="workspace-card workspace-settings-feed-section">
                            <h4>Moje zadania</h4>
                            <?php foreach ($notifications['tasks'] as $task): ?>
                                <a href="/tasks/<?= (int) $task['id'] ?>"><?= htmlspecialchars($task['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($notifications['deadlines'] !== []): ?>
                        <div class="workspace-card workspace-settings-feed-section">
                            <h4>Zbliżające się terminy</h4>
                            <?php foreach ($notifications['deadlines'] as $task): ?>
                                <a href="/tasks/<?= (int) $task['id'] ?>">
                                    <span><?= htmlspecialchars($task['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span>
                                    <time datetime="<?= htmlspecialchars($task['due_date'], ENT_QUOTES, 'UTF-8') ?>"><?= (new DateTimeImmutable($task['due_date']))->format('d.m.Y') ?></time>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($notifications['announcements'] !== []): ?>
                        <div class="workspace-card workspace-settings-feed-section">
                            <h4>Ogłoszenia</h4>
                            <?php foreach ($notifications['announcements'] as $announcement): ?>
                                <a href="/dashboard#announcements"><?= htmlspecialchars($announcement['title'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php else: ?>
            <section class="workspace-settings-content" aria-labelledby="settings-password">
                <h2 id="settings-password">Bezpieczeństwo</h2>
                <form class="workspace-card workspace-settings-password" method="post" action="/settings/password">
                    <h3>Zmiana hasła</h3>
                    <?php if ($error !== null): ?>
                        <p class="workspace-form-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>

                    <?php require __DIR__ . '/partials/csrf-field.html.php'; ?>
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
        <?php endif; ?>
    </div>
</main>
