<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/repositories/UserRepository.php';
require_once dirname(__DIR__) . '/PasswordResetMailer.php';

final class AuthController extends AppController
{
    private const DUMMY_PASSWORD_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

    public function __construct(private Closure $getUserRepository, private Closure $getNotificationRepository)
    {
    }

    public function showLogin(): void
    {
        $notice = $_SESSION['auth_notice'] ?? null;
        if ($notice === null && !empty($_SESSION['registration_success'])) {
            $notice = 'Konto zostało utworzone. Możesz się zalogować.';
        }
        unset($_SESSION['auth_notice'], $_SESSION['registration_success']);
        $this->loginForm(notice: $notice);
    }

    public function login(): void
    {
        if (!$this->validCsrf()) {
            http_response_code(403);
            $this->loginForm('Formularz wygasł. Spróbuj ponownie.');
            return;
        }

        $email = $this->readEmail();
        $attempts = $_SESSION['login_attempts'] ?? ['count' => 0, 'until' => 0];
        if ($attempts['until'] <= time()) {
            $attempts = ['count' => 0, 'until' => time() + 60];
        }
        if ($attempts['count'] >= 5) {
            http_response_code(429);
            header('Retry-After: ' . max(1, $attempts['until'] - time()));
            $this->loginForm('Zbyt wiele prób. Spróbuj za chwilę.', $email);
            return;
        }

        $password = $_POST['password'] ?? null;
        $user = $this->validEmail($email) ? ($this->getUserRepository)()->findByEmail($email) : null;
        $validPassword = is_string($password) && strlen($password) <= 72 && !str_contains($password, "\0")
            && password_verify($password, $user?->getPasswordHash() ?? self::DUMMY_PASSWORD_HASH);
        if (!$validPassword || $user === null) {
            $attempts['count']++;
            $_SESSION['login_attempts'] = $attempts;
            http_response_code(422);
            $this->loginForm('Nieprawidłowy adres e-mail lub hasło.', $email);
            return;
        }

        $this->renewSession();
        $_SESSION['user_id'] = $user->getId();
        $_SESSION['auth_stamp'] = hash('sha256', $user->getPasswordHash());
        header('Location: /dashboard', true, 303);
    }

    public function logout(): void
    {
        if (!$this->validCsrf()) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'Formularz wygasł. Odśwież stronę i spróbuj ponownie.';
            return;
        }
        $this->renewSession();
        header('Location: /login', true, 303);
    }

    public function showSettings(): void
    {
        $requestedSection = $_GET['section'] ?? null;
        $section = is_string($requestedSection) && in_array($requestedSection, ['profile', 'security', 'notifications'], true)
            ? $requestedSection : 'appearance';
        $this->settingsForm(section: $section);
    }

    public function saveProfile(): void
    {
        if (!$this->validCsrf()) {
            http_response_code(403);
            $this->settingsForm('Formularz wygasł. Spróbuj ponownie.', section: 'profile');
            return;
        }

        $name = $_POST['display_name'] ?? null;
        if (!is_string($name)) {
            http_response_code(422);
            $this->settingsForm('Podaj prawidłową nazwę użytkownika.', section: 'profile');
            return;
        }
        $name = trim($name);
        if ($name !== '' && !$this->validDisplayName($name)) {
            http_response_code(422);
            $this->settingsForm('Nazwa musi mieć od 2 do 80 znaków albo pozostać pusta.', section: 'profile', displayName: $name);
            return;
        }

        ($this->getUserRepository)()->updateDisplayName($_SESSION['user_id'], $name === '' ? null : $name);
        $this->redirectWithSuccess('/settings?section=profile', 'Zapisano profil.');
    }

    public function saveNotifications(): void
    {
        if (!$this->validCsrf()) {
            http_response_code(403);
            $this->settingsForm('Formularz wygasł. Spróbuj ponownie.', section: 'notifications');
            return;
        }

        $keys = ['notify_tasks', 'notify_deadlines', 'notify_announcements'];
        foreach ($keys as $key) {
            if (isset($_POST[$key]) && $_POST[$key] !== '1') {
                http_response_code(422);
                $this->settingsForm('Nieprawidłowe ustawienia powiadomień.', section: 'notifications');
                return;
            }
        }

        ($this->getUserRepository)()->updateNotifications(
            $_SESSION['user_id'],
            isset($_POST['notify_tasks']),
            isset($_POST['notify_deadlines']),
            isset($_POST['notify_announcements']),
        );
        $this->redirectWithSuccess('/settings?section=notifications', 'Zapisano ustawienia powiadomień.');
    }

    public function changePassword(): void
    {
        if (!$this->validCsrf()) {
            http_response_code(403);
            $this->settingsForm('Formularz wygasł. Spróbuj ponownie.');
            return;
        }

        $password = $_POST['password'] ?? null;
        $error = $this->passwordError($password);
        if ($error === null && $password !== ($_POST['password_confirmation'] ?? null)) {
            $error = 'Oba nowe hasła muszą być takie same.';
        }
        if ($error !== null) {
            http_response_code(422);
            $this->settingsForm($error);
            return;
        }

        $userId = $_SESSION['user_id'];
        $users = ($this->getUserRepository)();
        $oldHash = $users->passwordHash($userId);
        if ($oldHash === null || !hash_equals(hash('sha256', $oldHash), $_SESSION['auth_stamp'])) {
            $this->renewSession();
            header('Location: /login', true, 303);
            return;
        }

        $currentPassword = $_POST['current_password'] ?? null;
        if (!is_string($currentPassword) || strlen($currentPassword) > 72
            || str_contains($currentPassword, "\0") || !password_verify($currentPassword, $oldHash)) {
            http_response_code(422);
            $this->settingsForm('Obecne hasło jest nieprawidłowe.');
            return;
        }

        $newHash = password_hash($password, PASSWORD_BCRYPT);
        if (!$users->changePassword($userId, $oldHash, $newHash)) {
            $this->renewSession();
            header('Location: /login', true, 303);
            return;
        }

        $this->renewSession();
        $_SESSION['user_id'] = $userId;
        $_SESSION['auth_stamp'] = hash('sha256', $newHash);
        $this->redirectWithSuccess('/settings?section=security', 'Zmieniono hasło.');
    }

    private function settingsForm(
        ?string $error = null,
        string $section = 'security',
        ?string $displayName = null,
    ): void
    {
        $settings = ($this->getUserRepository)()->settings($_SESSION['user_id']);
        if ($settings === null) {
            throw new RuntimeException('Nie znaleziono konta użytkownika.');
        }
        $notifications = [];
        if ($section === 'notifications') {
            $repository = ($this->getNotificationRepository)();
            $today = $this->today();
            $notifications = [
                'tasks' => $settings['notify_tasks'] ? $repository->assignedTasks($_SESSION['user_id']) : [],
                'deadlines' => $settings['notify_deadlines']
                    ? $repository->deadlines($_SESSION['user_id'], $today->format('Y-m-d'), $today->modify('+7 days')->format('Y-m-d'))
                    : [],
                'announcements' => $settings['notify_announcements'] ? $repository->announcements() : [],
            ];
        }
        $this->render('settings', [
            'pageTitle' => 'Ustawienia',
            'workspaceSection' => '/settings',
            'settingsSection' => $section,
            'error' => $error,
            'settings' => $settings,
            'displayName' => $displayName ?? $settings['display_name'] ?? '',
            'notifications' => $notifications,
        ]);
    }

    public function showRegister(): void
    {
        $this->registrationForm();
    }

    public function register(): void
    {
        if (!$this->validCsrf()) {
            http_response_code(403);
            $this->registrationForm('Formularz wygasł. Spróbuj ponownie.');
            return;
        }

        $email = $this->readEmail();
        $name = $_POST['display_name'] ?? null;
        $name = is_string($name) ? trim($name) : '';
        $password = $_POST['password'] ?? null;
        $error = match (true) {
            !$this->validDisplayName($name) => 'Podaj nazwę użytkownika od 2 do 80 znaków.',
            !$this->validEmail($email) => 'Podaj prawidłowy adres e-mail.',
            default => $this->passwordError($password),
        };
        if ($error === null && $password !== ($_POST['password_confirmation'] ?? null)) {
            $error = 'Oba hasła muszą być takie same.';
        }
        if ($error !== null) {
            http_response_code(422);
            $this->registrationForm($error, $email, $name);
            return;
        }

        $users = ($this->getUserRepository)();
        $user = new User(null, $email, password_hash($password, PASSWORD_BCRYPT), displayName: $name);
        if (!$users->save($user)) {
            http_response_code(422);
            $this->registrationForm('Ten adres e-mail jest już zajęty.', $email, $name);
            return;
        }

        $_SESSION['auth_notice'] = 'Konto zostało utworzone. Możesz się zalogować.';
        header('Location: /login', true, 303);
    }

    public function showForgotPassword(): void
    {
        $requested = $_SESSION['password_reset_requested'] ?? false;
        unset($_SESSION['password_reset_requested']);
        $this->forgotPasswordForm(requested: $requested);
    }

    public function sendResetLink(): void
    {
        if (!$this->validCsrf()) {
            http_response_code(403);
            $this->forgotPasswordForm('Formularz wygasł. Spróbuj ponownie.');
            return;
        }

        $email = $this->readEmail();
        if (!$this->validEmail($email)) {
            http_response_code(422);
            $this->forgotPasswordForm('Podaj prawidłowy adres e-mail.', $email);
            return;
        }

        $token = bin2hex(random_bytes(32));
        $hash = hash('sha256', $token);
        $users = ($this->getUserRepository)();
        if ($users->requestPasswordReset($email, $hash)) {
            try {
                (new PasswordResetMailer())->send($email, $token);
            } catch (RuntimeException $exception) {
                $users->forgetPasswordReset($hash);
                error_log('ProjectHub: ' . $exception->getMessage());
            }
        }

        $_SESSION['password_reset_requested'] = true;
        header('Location: /forgot-password', true, 303);
    }

    public function showResetPassword(): void
    {
        $this->protectResetPage();
        if (array_key_exists('token', $_GET)) {
            unset($_SESSION['password_reset']);
            $token = $_GET['token'];
            if (is_string($token) && preg_match('/\\A[0-9a-f]{64}\\z/', $token) === 1) {
                $hash = hash('sha256', $token);
                if (($this->getUserRepository)()->canResetPassword($hash)) {
                    $_SESSION['password_reset'] = ['hash' => $hash, 'nonce' => bin2hex(random_bytes(32))];
                }
            }
            header('Location: /reset-password', true, 303);
            return;
        }

        $reset = $_SESSION['password_reset'] ?? null;
        if ($reset !== null && !($this->getUserRepository)()->canResetPassword($reset['hash'])) {
            unset($_SESSION['password_reset']);
            $reset = null;
        }
        $this->resetPasswordForm($reset['nonce'] ?? null);
    }

    public function resetPassword(): void
    {
        $this->protectResetPage();
        if (!$this->validCsrf()) {
            http_response_code(403);
            $this->resetPasswordForm(null, 'Formularz wygasł. Otwórz ponownie link z wiadomości.');
            return;
        }

        $reset = $_SESSION['password_reset'] ?? null;
        $nonce = $_POST['reset_nonce'] ?? null;
        if ($reset === null || !is_string($nonce) || !hash_equals($reset['nonce'], $nonce)) {
            http_response_code(422);
            $this->resetPasswordForm(null);
            return;
        }

        $password = $_POST['password'] ?? null;
        $error = $this->passwordError($password);
        if ($error === null && $password !== ($_POST['password_confirmation'] ?? null)) {
            $error = 'Oba hasła muszą być takie same.';
        }
        if ($error !== null) {
            http_response_code(422);
            $this->resetPasswordForm($nonce, $error);
            return;
        }

        if (!($this->getUserRepository)()->resetPassword($reset['hash'], password_hash($password, PASSWORD_BCRYPT))) {
            unset($_SESSION['password_reset']);
            http_response_code(422);
            $this->resetPasswordForm(null);
            return;
        }

        $this->renewSession();
        $_SESSION['auth_notice'] = 'Hasło zostało zmienione. Zaloguj się nowym hasłem.';
        header('Location: /login', true, 303);
    }

    private function loginForm(?string $error = null, string $email = '', ?string $notice = null): void
    {
        $this->render('login', ['pageTitle' => 'Logowanie', 'error' => $error, 'email' => $email, 'notice' => $notice]);
    }

    private function registrationForm(?string $error = null, string $email = '', string $displayName = ''): void
    {
        $this->render('register', [
            'pageTitle' => 'Rejestracja',
            'error' => $error,
            'email' => $email,
            'displayName' => $displayName,
        ]);
    }

    private function forgotPasswordForm(?string $error = null, string $email = '', bool $requested = false): void
    {
        $this->render('forgot-password', [
            'pageTitle' => 'Odzyskaj dostęp',
            'error' => $error,
            'email' => $email,
            'requested' => $requested,
        ]);
    }

    private function resetPasswordForm(?string $nonce, ?string $error = null): void
    {
        $this->render('reset-password', ['pageTitle' => 'Ustaw nowe hasło', 'nonce' => $nonce, 'error' => $error]);
    }

    private function readEmail(): string
    {
        $email = $_POST['email'] ?? '';
        return is_string($email) ? strtolower(trim($email)) : '';
    }

    private function validEmail(string $email): bool
    {
        return strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    private function validDisplayName(string $name): bool
    {
        $length = preg_match_all('/./us', $name);
        return $length !== false && $length >= 2 && $length <= 80 && preg_match('/\p{C}/u', $name) === 0;
    }

    private function passwordError(#[SensitiveParameter] mixed $password): ?string
    {
        if (!is_string($password) || preg_match('//u', $password) !== 1 || str_contains($password, "\0")) {
            return 'Podaj prawidłowe hasło.';
        }
        if (strlen($password) > 72) {
            return 'Hasło jest za długie. Wpisz krótsze hasło.';
        }
        return preg_match_all('/./us', $password) < 8 ? 'Hasło musi mieć co najmniej 8 znaków.' : null;
    }

    private function renewSession(): void
    {
        if (!session_regenerate_id(true)) {
            throw new RuntimeException('Nie udało się odnowić sesji.');
        }
        $_SESSION = ['csrf_token' => bin2hex(random_bytes(32))];
    }

    private function protectResetPage(): void
    {
        header('Referrer-Policy: no-referrer');
    }
}
