<?php

declare(strict_types=1);

final class PasswordResetMailer
{
    public function send(string $email, #[SensitiveParameter] string $token): void
    {
        $baseUrl = getenv('APP_URL') ?: 'http://localhost:8080';
        $url = parse_url($baseUrl);
        if (
            filter_var($baseUrl, FILTER_VALIDATE_URL) === false ||
            !in_array($url['scheme'] ?? '', ['http', 'https'], true) ||
            isset($url['query']) || isset($url['fragment']) || isset($url['user']) || isset($url['pass'])
        ) {
            throw new RuntimeException('Nieprawidłowy adres APP_URL.');
        }

        $link = rtrim($baseUrl, '/') . '/reset-password?token=' . rawurlencode($token);
        $message = json_encode([
            'From' => ['Email' => 'no-reply@projecthub.test', 'Name' => 'ProjectHub'],
            'To' => [['Email' => $email]],
            'Subject' => 'ProjectHub — ustaw nowe hasło',
            'Text' => "Aby ustawić nowe hasło, otwórz link:\n\n$link\n\n"
                . 'Link jest jednorazowy i ważny przez 30 minut. '
                . 'Jeśli nie proszono o zmianę hasła, zignoruj tę wiadomość.',
        ], JSON_THROW_ON_ERROR);
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/json\r\n",
            'content' => $message,
            'timeout' => 3,
            'follow_location' => 0,
        ]]);

        $response = @file_get_contents('http://mailpit:8025/api/v1/send', false, $context);
        if ($response === false || preg_match('~^HTTP/\S+ 2\d\d\b~', $http_response_header[0] ?? '') !== 1) {
            throw new RuntimeException('Mailpit nie przyjął wiadomości.');
        }
    }
}
