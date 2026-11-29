<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/repositories/TimeEntryRepository.php';

final class TimeEntryController extends AppController
{
    public function __construct(private TimeEntryRepository $entries)
    {
    }

    public function index(): void
    {
        $userId = $_SESSION['user_id'];
        $this->render('time', [
            'pageTitle' => 'Mój czas',
            'workspaceSection' => '/time',
            'totals' => $this->entries->totals($userId, TimeEntry::today()),
            'entries' => $this->entries->findAll($userId),
        ]);
    }

    public function create(): void
    {
        $this->form();
    }

    public function edit(int $id): void
    {
        $this->showEntryForm($id);
    }

    public function confirmDelete(int $id): void
    {
        $this->showEntryForm($id, deleting: true);
    }

    public function store(): void
    {
        $this->save();
    }

    public function update(int $id): void
    {
        $this->save($id);
    }

    public function delete(int $id): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }
        if (!$this->entries->delete($_SESSION['user_id'], $id)) {
            $this->notFound();
            return;
        }
        header('Location: /time', true, 303);
    }

    private function save(?int $id = null): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }
        $userId = $_SESSION['user_id'];
        $values = [];
        foreach (['worked_on', 'hours', 'minutes', 'description'] as $field) {
            $value = $_POST[$field] ?? '';
            $values[$field] = is_string($value) ? trim($value) : '';
        }

        $date = $values['worked_on'];
        $hours = ctype_digit($values['hours']) ? (int) $values['hours'] : -1;
        $minutes = ctype_digit($values['minutes']) ? (int) $values['minutes'] : -1;
        $description = $values['description'];
        $length = preg_match_all('/./us', $description);
        $error = match (true) {
            !$this->isValidDate($date) || $date > TimeEntry::today()->format('Y-m-d') => 'Podaj dzisiejszą lub wcześniejszą datę pracy.',
            $hours < 0 || $hours > 24 || $minutes < 0 || $minutes > 59
                || $hours * 60 + $minutes < 1 || $hours * 60 + $minutes > 1440 => 'Wpisz czas od 1 minuty do 24 godzin.',
            $length === false || $length === 0 || $length > 2000 || str_contains($description, "\0") => 'Wpisz opis pracy od 1 do 2000 znaków.',
            default => null,
        };
        if ($error !== null) {
            if ($id !== null && $this->entries->find($userId, $id) === null) {
                $this->notFound();
                return;
            }
            http_response_code(422);
            $this->form($id, $values, $error);
            return;
        }

        $duration = $hours * 60 + $minutes;
        if ($id === null) {
            $this->entries->create($userId, $date, $duration, $description);
        } elseif (!$this->entries->update($userId, $id, $date, $duration, $description)) {
            $this->notFound();
            return;
        }
        header('Location: /time', true, 303);
    }

    private function showEntryForm(int $id, bool $deleting = false): void
    {
        $entry = $this->entries->find($_SESSION['user_id'], $id);
        if ($entry === null) {
            $this->notFound();
            return;
        }
        $this->form($id, [
            'worked_on' => $entry->workedOn,
            'hours' => (string) intdiv($entry->minutes, 60),
            'minutes' => (string) ($entry->minutes % 60),
            'description' => $entry->description,
        ], deleting: $deleting);
    }

    private function form(?int $id = null, array $values = [], ?string $error = null, bool $deleting = false): void
    {
        $today = TimeEntry::today()->format('Y-m-d');
        $this->render('time-entry-form', [
            'pageTitle' => $deleting ? 'Usunąć wpis?' : ($id === null ? 'Zaloguj czas' : 'Edytuj wpis'),
            'workspaceSection' => '/time',
            'entryId' => $id,
            'today' => $today,
            'values' => $values + ['worked_on' => $today, 'hours' => '0', 'minutes' => '0', 'description' => ''],
            'error' => $error,
            'deleting' => $deleting,
        ]);
    }

    private function verifyCsrf(): bool
    {
        $token = $_POST['csrf_token'] ?? null;
        if (is_string($token) && hash_equals($_SESSION['csrf_token'], $token)) {
            return true;
        }
        http_response_code(403);
        echo 'Formularz wygasł. Otwórz go ponownie.';
        return false;
    }

    private function notFound(): void
    {
        http_response_code(404);
        $this->render('not-found', ['pageTitle' => 'Nie znaleziono wpisu', 'workspaceSection' => '/time']);
    }
}
