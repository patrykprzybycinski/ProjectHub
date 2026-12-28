<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/WorkspaceAccess.php';

abstract class AppController
{
    protected const CSRF_ERROR = 'Formularz wygasł. Spróbuj ponownie.';

    private function validCsrf(): bool
    {
        $token = $_POST['csrf_token'] ?? null;
        $expected = $_SESSION['csrf_token'] ?? null;
        return is_string($token) && is_string($expected) && hash_equals($expected, $token);
    }

    protected function requireCsrf(?Closure $onFailure = null): bool
    {
        if ($this->validCsrf()) {
            return true;
        }
        if ($onFailure === null) {
            $this->respondError(self::CSRF_ERROR, 403);
        } else {
            http_response_code(403);
            $onFailure(self::CSRF_ERROR);
        }
        return false;
    }

    protected function workspaceAccess(): WorkspaceAccess
    {
        return new WorkspaceAccess($_SESSION['user_id'], $_SESSION['user_role']);
    }

    protected function wantsJson(): bool
    {
        return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    }

    protected function respondJson(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    protected function respondError(string $message, int $status): void
    {
        if ($this->wantsJson()) {
            $this->respondJson(['error' => $message], $status);
            return;
        }
        http_response_code($status);
        header('Content-Type: text/plain; charset=UTF-8');
        echo $message;
    }

    protected function today(): DateTimeImmutable
    {
        return new DateTimeImmutable('today', new DateTimeZone('Europe/Warsaw'));
    }

    protected function isValidDate(string $date): bool
    {
        return preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $date, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    protected function redirectWithSuccess(string $url, string $message): void
    {
        $this->workspaceNotice($message);
        header('Location: ' . $url, true, 303);
    }

    protected function workspaceNotice(string $message): void
    {
        $_SESSION['workspace_notice'] = $message;
    }

    protected function render(string $template, array $variables = []): void
    {
        $viewDirectory = dirname(__DIR__, 2) . '/public/views';
        $templatePath = $viewDirectory . '/' . $template . '.html.php';

        if (!is_file($templatePath)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        $assetUrl = static function (string $file): string {
            $version = substr(hash_file('sha256', dirname(__DIR__, 2) . '/public/' . $file), 0, 12);
            return '/' . $file . '?v=' . $version;
        };
        extract($variables, EXTR_SKIP);

        ob_start();
        try {
            require $templatePath;
            $content = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        require $viewDirectory . '/layout.html.php';
    }
}
