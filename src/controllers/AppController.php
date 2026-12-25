<?php

declare(strict_types=1);

abstract class AppController
{
    protected function isValidDate(string $date): bool
    {
        return preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $date, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    protected function render(string $template, array $variables = []): void
    {
        $templatePath = dirname(__DIR__, 2) . '/public/views/' . $template . '.html.php';

        if (!is_file($templatePath)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        extract($variables, EXTR_SKIP);

        ob_start();
        try {
            require $templatePath;
            $content = ob_get_contents();
        } finally {
            ob_end_clean();
        }

        require __DIR__ . '/../../public/views/layout.html.php';
    }
}
