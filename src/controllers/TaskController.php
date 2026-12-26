<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/repositories/ProjectRepository.php';
require_once dirname(__DIR__) . '/repositories/TaskRepository.php';

final class TaskController extends AppController
{
    public function __construct(
        private TaskRepository $tasks,
        private ProjectRepository $projects,
    ) {
    }

    public function index(): void
    {
        $showAll = ($_GET['scope'] ?? null) === 'all';
        $tasks = $this->tasks->findAll(assigneeId: $showAll ? null : $_SESSION['user_id']);
        $completedCount = count(array_filter($tasks, static fn (Task $task): bool => $task->status === 'done'));
        $firstTask = $tasks[0] ?? null;
        $this->render('tasks', [
            'pageTitle' => $showAll ? 'Wszystkie zadania' : 'Moje zadania',
            'showAll' => $showAll,
            'today' => $this->today()->format('Y-m-d'),
            'workspaceSection' => '/tasks',
            'tasks' => $tasks,
            'completedCount' => $completedCount,
            'nextDueDate' => $firstTask?->status === 'done' ? null : $firstTask?->dueDate,
        ]);
    }

    public function create(): void
    {
        $projectId = $this->positiveId($_GET['project_id'] ?? '');
        $stage = $this->positiveId($_GET['stage'] ?? '');
        $status = $_GET['status'] ?? null;
        $this->form([
            'project_id' => (string) $projectId,
            'stage' => (string) $stage,
            'status' => is_string($status) && isset(Task::STATUSES[$status]) ? $status : 'pending',
        ]);
    }

    public function store(): void
    {
        $this->save();
    }

    public function edit(int $id): void
    {
        $task = $this->tasks->find($id);
        if ($task === null) {
            $this->notFound();
            return;
        }

        $this->form([
            'title' => $task->title,
            'status' => $task->status,
            'project_id' => (string) $task->projectId,
            'due_date' => $task->dueDate?->format('Y-m-d') ?? '',
            'stage' => (string) $task->stage,
            'assignee_id' => (string) $task->assigneeId,
        ], taskId: $id);
    }

    public function update(int $id): void
    {
        $this->save($id);
    }

    private function save(?int $taskId = null): void
    {
        if (!$this->validCsrf()) {
            http_response_code(403);
            $this->form(error: 'Formularz wygasł. Spróbuj ponownie.', taskId: $taskId);
            return;
        }

        $values = [];
        foreach (['title', 'status', 'project_id', 'due_date', 'stage', 'assignee_id'] as $field) {
            $value = $_POST[$field] ?? ($field === 'status' ? 'pending' : '');
            if (!is_string($value)) {
                http_response_code(422);
                $this->form(error: 'Nieprawidłowy format danych formularza.', taskId: $taskId);
                return;
            }
            $values[$field] = trim($value);
        }

        $title = $values['title'];
        $status = $values['status'];
        $dueDate = $values['due_date'];
        $projectId = $this->positiveId($values['project_id']);
        $stage = $this->positiveId($values['stage']);
        $assigneeId = $this->positiveId($values['assignee_id']);

        $titleLength = preg_match_all('/./us', $title);
        $error = match (true) {
            $titleLength === false || $titleLength === 0 || $titleLength > 150 || str_contains($title, "\0")
                => 'Tytuł zadania musi mieć od 1 do 150 znaków.',
            !isset(Task::STATUSES[$status]) => 'Wybierz prawidłowy status zadania.',
            $projectId === false => 'Wybierz istniejący projekt.',
            $stage === false || ($stage !== null && ($projectId === null || $stage > Project::MAX_STAGES))
                => 'Wybierz etap należący do projektu.',
            $assigneeId === false || ($assigneeId !== null && $projectId === null) => 'Wybierz osobę z zespołu projektu.',
            $dueDate !== '' && !$this->isValidDate($dueDate) => 'Podaj prawidłowy termin zadania.',
            default => null,
        };
        if ($error !== null) {
            http_response_code(422);
            $this->form($values, $error, $taskId);
            return;
        }

        try {
            $dueDate = $dueDate === '' ? null : $dueDate;
            if ($taskId === null) {
                $this->tasks->create($title, $status, $projectId, $dueDate, $stage, $assigneeId);
            } elseif (!$this->tasks->update($taskId, $title, $status, $projectId, $dueDate, $stage, $assigneeId)) {
                $this->notFound();
                return;
            }
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23503') {
                throw $exception;
            }
            http_response_code(422);
            $this->form($values, 'Sprawdź projekt, etap i czy wybrana osoba nadal należy do zespołu.', $taskId);
            return;
        }
        $returnUrl = ($_GET['from_board'] ?? null) === '1' && $projectId !== null
            ? '/projects/' . $projectId . '/stages/' . ($stage ?? 1)
            : ($assigneeId === $_SESSION['user_id'] ? '/tasks' : '/tasks?scope=all');
        header('Location: ' . $returnUrl, true, 303);
    }

    private function positiveId(mixed $value): int|false|null
    {
        return $value === '' ? null : filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    }

    private function form(array $values = [], ?string $error = null, ?int $taskId = null): void
    {
        $fromBoard = ($_GET['from_board'] ?? null) === '1';
        $projectId = $this->positiveId($values['project_id'] ?? '');
        $stage = $this->positiveId($values['stage'] ?? '');
        $returnUrl = $fromBoard && $projectId && $stage
            ? '/projects/' . $projectId . '/stages/' . $stage
            : (($_GET['scope'] ?? null) === 'all' ? '/tasks?scope=all' : '/tasks');
        $this->render('task-create', [
            'pageTitle' => $taskId === null ? 'Nowe zadanie' : 'Edycja zadania',
            'workspaceSection' => '/tasks',
            'taskId' => $taskId,
            'projects' => $this->projects->findAll(),
            'taskOptions' => $this->projects->taskOptions(),
            'returnUrl' => $returnUrl,
            'fromBoard' => $fromBoard,
            'values' => $values + ['title' => '', 'status' => 'pending', 'project_id' => '', 'due_date' => '',
                'stage' => '', 'assignee_id' => ''],
            'error' => $error,
        ]);
    }

    private function notFound(): void
    {
        http_response_code(404);
        $this->render('not-found', ['pageTitle' => 'Nie znaleziono zadania', 'workspaceSection' => '/tasks']);
    }
}
