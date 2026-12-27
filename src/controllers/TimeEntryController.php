<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/repositories/TimeEntryRepository.php';
require_once dirname(__DIR__) . '/repositories/TaskRepository.php';
require_once dirname(__DIR__) . '/TaskDetailsPage.php';

final class TimeEntryController extends AppController
{
    public function __construct(private TimeEntryRepository $entries, private TaskRepository $tasks, private TaskDetailsPage $taskDetails)
    {
    }

    public function index(): void
    {
        $userId = $_SESSION['user_id'];
        $today = $this->today();
        $projectOptions = $this->entries->projectOptions($userId);
        $selectedProject = $_GET['project'] ?? '';
        $projectId = is_string($selectedProject) && isset($projectOptions[$selectedProject]) ? (int) $selectedProject : null;
        $selectedMonth = $_GET['month'] ?? '';
        $month = is_string($selectedMonth) && $this->isValidDate($selectedMonth . '-01')
            ? new DateTimeImmutable($selectedMonth . '-01', $today->getTimezone())
            : null;
        $entries = $this->entries->findAll($userId, $projectId, $month);
        $this->render('time', [
            'pageTitle' => 'Mój czas',
            'workspaceSection' => '/time',
            'totals' => $month === null ? $this->entries->totals($userId, $today, $projectId) : [],
            'entries' => $entries,
            'projectOptions' => $projectOptions,
            'selectedProject' => $projectId,
            'selectedMonth' => $month?->format('Y-m') ?? '',
            'monthTotal' => $month === null ? null : array_sum(array_map(static fn (TimeEntry $entry): int => $entry->minutes, $entries)),
        ]);
    }

    public function edit(int $id): void
    {
        $this->showEntryForm($id);
    }

    public function showTask(int $taskId): void
    {
        $task = $this->tasks->find($taskId);
        if ($task === null) {
            $this->taskNotFound();
            return;
        }
        $this->taskForm($task);
    }

    public function storeForTask(int $taskId): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }
        $task = $this->tasks->find($taskId);
        if ($task === null) {
            $this->taskNotFound();
            return;
        }
        if (!$task->canLogTime($_SESSION['user_id'])) {
            http_response_code(403);
            $this->taskForm($task, error: 'Czas mogą logować osoby przypisane do zadania w etapie projektu.');
            return;
        }
        $values = $this->submittedValues();
        [$duration, $error] = $this->validateValues($values);
        if ($error !== null) {
            http_response_code(422);
            $this->taskForm($task, $values, $error);
            return;
        }
        if (!$this->entries->logTaskTime($_SESSION['user_id'], $taskId, $values['worked_on'], $duration, $values['description'])) {
            http_response_code(409);
            $this->taskForm($task, $values, 'Przypisanie do zadania się zmieniło. Odśwież stronę i spróbuj ponownie.');
            return;
        }
        $this->redirectWithSuccess('/tasks/' . $taskId, 'Zalogowano czas.');
    }

    public function confirmDelete(int $id): void
    {
        $this->showEntryForm($id, deleting: true);
    }

    public function update(int $id): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }
        $userId = $_SESSION['user_id'];
        $values = $this->submittedValues();
        [$duration, $error] = $this->validateValues($values);
        if ($error !== null) {
            if ($this->entries->find($userId, $id) === null) {
                $this->notFound();
                return;
            }
            http_response_code(422);
            $this->form($id, $values, $error);
            return;
        }

        if (!$this->entries->update($userId, $id, $values['worked_on'], $duration, $values['description'])) {
            $this->notFound();
            return;
        }
        $this->redirectWithSuccess('/time', 'Zapisano zmiany wpisu czasu.');
    }

    private function submittedValues(): array
    {
        $values = [];
        foreach (['worked_on', 'hours', 'minutes', 'description'] as $field) {
            $value = $_POST[$field] ?? '';
            $values[$field] = is_string($value) ? trim($value) : '';
        }
        return $values;
    }

    private function validateValues(array $values): array
    {
        $date = $values['worked_on'];
        $hours = ctype_digit($values['hours']) ? (int) $values['hours'] : -1;
        $minutes = ctype_digit($values['minutes']) ? (int) $values['minutes'] : -1;
        $description = $values['description'];
        $length = preg_match_all('/./us', $description);
        $error = match (true) {
            !$this->isValidDate($date) || $date > $this->today()->format('Y-m-d') => 'Podaj dzisiejszą lub wcześniejszą datę pracy.',
            $hours < 0 || $hours > 24 || $minutes < 0 || $minutes > 59
                || $hours * 60 + $minutes < 1 || $hours * 60 + $minutes > 1440 => 'Wpisz czas od 1 minuty do 24 godzin.',
            $length === false || $length === 0 || $length > 2000 || str_contains($description, "\0") => 'Wpisz opis pracy od 1 do 2000 znaków.',
            default => null,
        };
        return [$hours * 60 + $minutes, $error];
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
        $this->redirectWithSuccess('/time', 'Usunięto wpis czasu.');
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

    private function form(int $id, array $values, ?string $error = null, bool $deleting = false): void
    {
        $today = $this->today()->format('Y-m-d');
        $this->render('time-entry-form', [
            'pageTitle' => $deleting ? 'Usunąć wpis?' : 'Edytuj wpis',
            'workspaceSection' => '/time',
            'returnUrl' => '/time',
            'action' => '/time/' . $id . ($deleting ? '/delete' : '/update'),
            'today' => $today,
            'values' => $values,
            'error' => $error,
            'deleting' => $deleting,
        ]);
    }

    private function taskForm(Task $task, array $values = [], ?string $error = null): void
    {
        if ($error !== null) {
            $this->workspaceNotice($error);
        }
        $this->render('task-details', $this->taskDetails->data($task, $_SESSION['user_id'], $this->today(), $values));
    }

    private function taskNotFound(): void
    {
        http_response_code(404);
        $this->render('not-found', ['pageTitle' => 'Nie znaleziono zadania', 'workspaceSection' => '/tasks']);
    }

    private function verifyCsrf(): bool
    {
        if ($this->validCsrf()) {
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
