<?php

declare(strict_types=1);

final class DemoClient
{
    private string $session = '';

    public function __construct(private string $baseUrl)
    {
    }

    public function request(string $method, string $path, array $data = [], bool $json = false): array
    {
        $headers = ['Content-Type: application/x-www-form-urlencoded', 'Accept: ' . ($json ? 'application/json' : 'text/html')];
        if ($this->session !== '') {
            $headers[] = 'Cookie: ' . $this->session;
        }
        $context = stream_context_create(['http' => [
            'method' => $method,
            'header' => $headers,
            'content' => http_build_query($data),
            'ignore_errors' => true,
            'follow_location' => 0,
            'timeout' => 10,
        ]]);
        $body = @file_get_contents($this->baseUrl . $path, false, $context);
        $responseHeaders = $http_response_header ?? [];
        if ($body === false || preg_match('/^HTTP\/\S+ (\d{3})/', $responseHeaders[0] ?? '', $status) !== 1) {
            throw new RuntimeException("Brak odpowiedzi dla $method $path.");
        }
        foreach ($responseHeaders as $header) {
            if (preg_match('/^Set-Cookie: (PHPSESSID=[^;]*)/i', $header, $session) === 1) {
                $this->session = str_contains($header, 'Max-Age=0') ? '' : $session[1];
            }
        }
        return ['status' => (int) $status[1], 'body' => $body, 'headers' => $responseHeaders];
    }

    public function token(string $page): string
    {
        $html = expectStatus($this->request('GET', $page), 200)['body'];
        if (preg_match('/name="csrf_token" value="([a-f0-9]{64})"/', $html, $token) !== 1) {
            throw new RuntimeException("Brak tokenu CSRF na stronie $page.");
        }
        return $token[1];
    }

    public function login(string $email, string $password): void
    {
        expectStatus($this->request('POST', '/login', [
            'email' => $email, 'password' => $password, 'csrf_token' => $this->token('/login'),
        ]), 303, 'Location: /dashboard');
    }

    public function copy(): self
    {
        return clone $this;
    }
}

function expectStatus(array $response, int $status, ?string $header = null): array
{
    if ($response['status'] !== $status || ($header !== null && !in_array($header, $response['headers'], true))) {
        throw new RuntimeException("Oczekiwano HTTP $status i nagłówka " . ($header ?? 'dowolnego') . '. Otrzymano HTTP ' . $response['status'] . '.');
    }
    return $response;
}

function readJson(array $response): array
{
    if (!in_array('Content-Type: application/json; charset=UTF-8', $response['headers'], true)) {
        throw new RuntimeException('Odpowiedź nie zawiera typu application/json.');
    }
    return json_decode($response['body'], true, flags: JSON_THROW_ON_ERROR);
}

try {
    $baseUrl = rtrim($argv[1] ?? 'http://server', '/');
    $member = new DemoClient($baseUrl);
    $manager = new DemoClient($baseUrl);
    $admin = new DemoClient($baseUrl);
    expectStatus($member->request('GET', '/dashboard/my-work', json: true), 401);
    $member->login('zespol@projecthub.example', 'ProjectHubDemo-Guest!');
    $manager->login('kierownik@projecthub.example', 'ProjectHubDemo-User!');
    $admin->login('admin@projecthub.example', 'ProjectHubDemo-Admin!');

    $tasks = readJson(expectStatus($member->request('GET', '/api/tasks', json: true), 200));
    $task = array_values(array_filter($tasks, static fn (array $item): bool => $item['title'] === 'Formularz zgłoszenia'))[0] ?? null;
    if ($task === null) {
        throw new RuntimeException('Brak zadania z danych demonstracyjnych.');
    }
    $projectId = $task['projectId'];
    $taskId = $task['id'];
    $edit = "/projects/$projectId/edit";
    $board = "/projects/$projectId/stages/2";
    $move = "$board/tasks/$taskId/move";
    expectStatus($member->request('GET', $edit), 403);
    expectStatus($member->request('POST', "/projects/$projectId/delete", ['csrf_token' => $member->token($board)]), 403);
    expectStatus($member->request('GET', "/tasks/$taskId/edit"), 403);
    expectStatus($manager->request('GET', $edit), 200);
    expectStatus($admin->request('GET', $edit), 200);
    expectStatus($manager->request('GET', '/projects/no-id'), 404);
    $summary = readJson(expectStatus($member->request('GET', '/dashboard/my-work', json: true), 200));
    if ($summary['dueToday'] < 1 || !str_contains($summary['content'], 'Formularz zgłoszenia')) {
        throw new RuntimeException('Panel nie pokazuje przypisanego zadania na dziś.');
    }

    $csrf = $member->token($board);
    readJson(expectStatus($member->request('POST', $move, ['status' => 'review'], json: true), 403));
    readJson(expectStatus($member->request('POST', $move, ['csrf_token' => $csrf, 'status' => 'invalid'], json: true), 422));
    $target = $task['state'] === 'review' ? 'active' : 'review';
    $moved = readJson(expectStatus($member->request('POST', $move, ['csrf_token' => $csrf, 'status' => $target], json: true), 200));
    if ($moved['taskId'] !== $taskId || $moved['status'] !== $target) {
        throw new RuntimeException('Odpowiedź Kanbana zawiera nieprawidłowe dane.');
    }
    expectStatus($member->request('POST', $move, ['csrf_token' => $csrf, 'status' => $task['state']]), 303);
    $priorSession = $member->copy();
    $logout = expectStatus($member->request('POST', '/logout', ['csrf_token' => $csrf]), 303, 'Location: /login');
    if (preg_grep('/^Set-Cookie: PHPSESSID=.*Max-Age=0/i', $logout['headers']) === []) {
        throw new RuntimeException('Wylogowanie nie wygasiło cookie.');
    }
    expectStatus($member->request('GET', '/dashboard'), 303, 'Location: /login');
    expectStatus($member->request('GET', '/dashboard/my-work', json: true), 401);
    expectStatus($priorSession->request('GET', '/dashboard/my-work', json: true), 401);
    expectStatus($member->request('POST', "/projects/$projectId/delete"), 401);
    fwrite(STDOUT, 'OK HTTP: logowanie, uprawnienia, CSRF, JSON Kanbana i wylogowanie.' . PHP_EOL);
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
