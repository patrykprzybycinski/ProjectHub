<?php

declare(strict_types=1);

abstract class AppController
{
    protected function validCsrf(): bool
    {
        $token = $_POST['csrf_token'] ?? null;
        $expected = $_SESSION['csrf_token'] ?? null;
        return is_string($token) && is_string($expected) && hash_equals($expected, $token);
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
