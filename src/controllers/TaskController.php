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
        $tasks = $this->tasks->findAll();
        $completedCount = count(array_filter($tasks, static fn (Task $task): bool => $task->status === 'done'));
        $firstTask = $tasks[0] ?? null;
        $this->render('tasks', [
            'pageTitle' => 'Moje zadania',
            'workspaceSection' => '/tasks',
            'tasks' => $tasks,
            'completedCount' => $completedCount,
            'nextDueDate' => $firstTask?->status === 'done' ? null : $firstTask?->dueDate,
        ]);
    }

    public function create(): void
    {
        $projectId = filter_var($_GET['project_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $this->form(['project_id' => $projectId === false ? '' : (string) $projectId]);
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
        ], taskId: $id);
    }

    public function update(int $id): void
    {
        $this->save($id);
    }

    private function save(?int $taskId = null): void
    {
        $token = $_POST['csrf_token'] ?? null;
        if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            $this->form(error: 'Formularz wygasł. Spróbuj ponownie.', taskId: $taskId);
            return;
        }

        $values = [];
        foreach (['title', 'status', 'project_id', 'due_date'] as $field) {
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
        $projectId = $values['project_id'] === '' ? null : filter_var(
            $values['project_id'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]],
        );

        $titleLength = preg_match_all('/./us', $title);
        $error = match (true) {
            $titleLength === false || $titleLength === 0 || $titleLength > 150 || str_contains($title, "\0")
                => 'Tytuł zadania musi mieć od 1 do 150 znaków.',
            !isset(Task::STATUSES[$status]) => 'Wybierz prawidłowy status zadania.',
            $projectId === false => 'Wybierz istniejący projekt.',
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
                $this->tasks->create($title, $status, $projectId, $dueDate);
            } elseif (!$this->tasks->update($taskId, $title, $status, $projectId, $dueDate)) {
                $this->notFound();
                return;
            }
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23503') {
                throw $exception;
            }
            http_response_code(422);
            $this->form($values, 'Wybrany projekt już nie istnieje. Wybierz inny projekt.', $taskId);
            return;
        }
        header('Location: /tasks', true, 303);
    }

    private function isValidDate(string $date): bool
    {
        return preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $date, $parts) === 1
            && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1]);
    }

    private function form(array $values = [], ?string $error = null, ?int $taskId = null): void
    {
        $this->render('task-create', [
            'pageTitle' => $taskId === null ? 'Nowe zadanie' : 'Edycja zadania',
            'workspaceSection' => '/tasks',
            'taskId' => $taskId,
            'projects' => $this->projects->findAll(),
            'values' => $values + ['title' => '', 'status' => 'pending', 'project_id' => '', 'due_date' => ''],
            'error' => $error,
        ]);
    }

    private function notFound(): void
    {
        http_response_code(404);
        $this->render('not-found', ['pageTitle' => 'Nie znaleziono zadania', 'workspaceSection' => '/tasks']);
    }
}
