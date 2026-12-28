<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/repositories/ProjectRepository.php';
require_once dirname(__DIR__) . '/repositories/TaskRepository.php';
require_once dirname(__DIR__) . '/TaskDetailsPage.php';

final class TaskController extends AppController
{
    public function __construct(
        private TaskRepository $tasks,
        private ProjectRepository $projects,
        private TaskDetailsPage $taskDetails,
    ) {
    }

    public function index(): void
    {
        $userId = $_SESSION['user_id'];
        $projectOptions = $this->tasks->assignedProjectOptions($userId);
        $selectedProject = $_GET['project'] ?? '';
        $projectId = is_string($selectedProject) && isset($projectOptions[$selectedProject]) ? (int) $selectedProject : null;
        $tasks = $this->tasks->findAll(projectId: $projectId, assigneeId: $userId);
        $completedCount = count(array_filter($tasks, static fn (Task $task): bool => $task->status === 'done'));
        $firstTask = $tasks[0] ?? null;
        $this->render('tasks', [
            'pageTitle' => 'Moje zadania',
            'today' => $this->today()->format('Y-m-d'),
            'workspaceSection' => '/tasks',
            'tasks' => $tasks,
            'projectOptions' => $projectOptions,
            'selectedProject' => $projectId,
            'completedCount' => $completedCount,
            'nextDueDate' => $firstTask?->status === 'done' ? null : $firstTask?->dueDate,
        ]);
    }

    public function create(int $id, int $stage): void
    {
        $board = $this->boardContext($id, $stage);
        if ($board === null) {
            $this->notFound();
            return;
        }
        if (!$this->requireProjectManagement($board['project']->managerId)) {
            return;
        }
        $status = $_GET['status'] ?? null;
        $this->form([
            'status' => is_string($status) && isset(Task::STATUSES[$status]) ? $status : 'pending',
        ], board: $board);
    }

    public function store(int $id, int $stage): void
    {
        $board = $this->boardContext($id, $stage);
        if ($board === null) {
            $this->notFound();
            return;
        }
        if (!$this->requireProjectManagement($board['project']->managerId)) {
            return;
        }
        $this->save(board: $board);
    }

    private function boardContext(int $id, int $stage): ?array
    {
        $project = $this->projects->find($id);
        if ($project === null) {
            return null;
        }
        $stages = $this->projects->stages($id);
        if (!isset($stages[$stage])) {
            return null;
        }
        return [
            'projectId' => $id,
            'projectTitle' => $project->getTitle(),
            'stage' => $stage,
            'stageName' => $stages[$stage]['name'],
            'url' => '/projects/' . $id . '/stages/' . $stage,
            'project' => $project,
            'stages' => $stages,
        ];
    }

    public function edit(int $id): void
    {
        $task = $this->tasks->find($id);
        if ($task === null) {
            $this->notFound();
            return;
        }
        if (!$this->requireProjectManagement($this->managerId($task->projectId))) {
            return;
        }

        $this->form([
            'title' => $task->title,
            'status' => $task->status,
            'project_id' => (string) $task->projectId,
            'due_date' => $task->dueDate?->format('Y-m-d') ?? '',
            'start_date' => $task->startDate?->format('Y-m-d') ?? '',
            'stage' => (string) $task->stage,
            'assignees' => array_keys($task->assignees),
            'description' => $task->description ?? '',
            'priority' => $task->priority,
            'estimate_hours' => $task->estimateHours ?? '',
        ], task: $task);
    }

    public function update(int $id): void
    {
        $task = $this->tasks->find($id);
        if ($task === null) {
            $this->notFound();
            return;
        }
        if (!$this->requireProjectManagement($this->managerId($task->projectId))) {
            return;
        }
        $this->save(task: $task);
    }

    private function save(?Task $task = null, ?array $board = null): void
    {
        if (!$this->requireCsrf(fn (string $message) => $this->form(error: $message, task: $task, board: $board))) {
            return;
        }

        $values = [];
        $defaults = ['status' => 'pending', 'priority' => 'normal'];
        foreach (['title', 'status', 'project_id', 'due_date', 'stage', 'start_date', 'estimate_hours', 'description', 'priority'] as $field) {
            $value = $_POST[$field] ?? $defaults[$field] ?? '';
            if (!is_string($value)) {
                http_response_code(422);
                $this->form(error: 'Nieprawidłowy format danych formularza.', task: $task, board: $board);
                return;
            }
            $values[$field] = trim($value);
        }

        $title = $values['title'];
        $status = $values['status'];
        $dueDate = $values['due_date'];
        $startDate = $values['start_date'];
        $estimate = str_replace(',', '.', $values['estimate_hours']);
        $projectId = $board['projectId'] ?? $this->positiveId($values['project_id']);
        $stage = $board['stage'] ?? $this->positiveId($values['stage']);
        $assigneeIds = $this->assigneeIds($_POST['assignees'] ?? []);
        $values['assignees'] = $assigneeIds ?? [];

        $titleLength = preg_match_all('/./us', $title);
        $descriptionLength = preg_match_all('/./us', $values['description']);
        $error = match (true) {
            $titleLength === false || $titleLength === 0 || $titleLength > 150 || str_contains($title, "\0")
                => 'Tytuł zadania musi mieć od 1 do 150 znaków.',
            !isset(Task::STATUSES[$status]) => 'Wybierz prawidłowy status zadania.',
            $projectId === false => 'Wybierz istniejący projekt.',
            $stage === false || ($stage !== null && ($projectId === null || $stage > Project::MAX_STAGES))
                => 'Wybierz etap należący do projektu.',
            $assigneeIds === null || ($assigneeIds !== [] && $projectId === null) => 'Wybierz osoby z zespołu projektu.',
            ($startDate !== '' && !$this->isValidDate($startDate)) || ($dueDate !== '' && !$this->isValidDate($dueDate))
                => 'Podaj prawidłowe daty zadania.',
            $startDate !== '' && $dueDate !== '' && $startDate > $dueDate
                => 'Termin zakończenia musi przypadać w dniu rozpoczęcia lub później.',
            $estimate !== '' && (preg_match('/\A[0-9]{1,4}(?:\.[0-9]{1,2})?\z/', $estimate) !== 1 || (float) $estimate <= 0)
                => 'Podaj estymację od 0,01 do 9999,99 godziny.',
            $descriptionLength === false || $descriptionLength > 4000 || str_contains($values['description'], "\0")
                => 'Opis zadania może mieć do 4000 znaków.',
            !isset(Task::PRIORITIES[$values['priority']]) => 'Wybierz prawidłowy priorytet.',
            default => null,
        };
        if ($error !== null) {
            http_response_code(422);
            $this->form($values, $error, $task, $board);
            return;
        }
        if ($task !== null && $projectId !== $task->projectId) {
            $destination = $projectId === null ? null : $this->projects->find($projectId);
            if ($projectId !== null && $destination === null) {
                http_response_code(422);
                $this->form($values, 'Wybierz istniejący projekt.', $task);
                return;
            }
            if (!$this->requireProjectManagement($destination?->managerId)) {
                return;
            }
        }

        $fields = [
            'title' => $title,
            'status' => $status,
            'project_id' => $projectId,
            'stage' => $projectId === null ? null : ($stage ?? 1),
            'start_date' => $startDate === '' ? null : $startDate,
            'due_date' => $dueDate === '' ? null : $dueDate,
            'description' => $values['description'] === '' ? null : $values['description'],
            'estimate_hours' => $estimate === '' ? null : $estimate,
            'priority' => $values['priority'],
        ];
        try {
            if ($task === null) {
                $this->tasks->create($fields, $assigneeIds);
            } elseif (!$this->tasks->update($task->id, $fields, $assigneeIds)) {
                $this->notFound();
                return;
            }
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23503') {
                throw $exception;
            }
            http_response_code(422);
            $this->form($values, 'Sprawdź projekt, etap i czy wybrane osoby nadal należą do zespołu.', $task, $board);
            return;
        }
        $returnUrl = $board['url'] ?? '/tasks/' . $task->id;
        $this->redirectWithSuccess($returnUrl, $task === null ? 'Dodano zadanie.' : 'Zapisano zmiany zadania.');
    }

    private function positiveId(mixed $value): int|false|null
    {
        return $value === '' ? null : filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    }

    private function assigneeIds(mixed $values): ?array
    {
        if (!is_array($values)) {
            return null;
        }
        $ids = [];
        foreach ($values as $value) {
            if (!is_string($value) || !is_int($id = $this->positiveId($value))) {
                return null;
            }
            $ids[$id] = $id;
        }
        ksort($ids);
        return array_values($ids);
    }

    private function form(array $values = [], ?string $error = null, ?Task $task = null, ?array $board = null): void
    {
        $returnUrl = $board['url'] ?? '/tasks/' . $task->id;
        $action = $board !== null ? $board['url'] . '/tasks' : $returnUrl . '/update';
        $access = $this->workspaceAccess();
        $projects = $board === null ? array_filter(
            $this->projects->findAll(),
            static fn (Project $project): bool => $access->canManageProject($project->managerId),
        ) : [];
        $projectIds = array_map(static fn (Project $project): int => $project->getId(), $projects);
        $editor = [
            'canDetachTask' => $access->canManageProject(null),
            'editorTitle' => $task === null ? 'Nowe zadanie' : 'Edycja zadania',
            'taskId' => $task?->id,
            'projects' => $projects,
            'taskOptions' => $projectIds === [] ? [] : array_intersect_key($this->projects->taskOptions(), array_flip($projectIds)),
            'boardMembers' => $board === null ? [] : $this->projects->members($board['projectId']),
            'board' => $board,
            'returnUrl' => $returnUrl,
            'action' => $action,
            'values' => $values + ['title' => '', 'status' => 'pending', 'project_id' => '', 'due_date' => '',
                'stage' => '', 'assignees' => [], 'start_date' => '', 'description' => '', 'estimate_hours' => '', 'priority' => 'normal'],
            'error' => $error,
        ];
        if ($task !== null) {
            $details = $this->taskDetails->data($task, $_SESSION['user_id'], $access, $this->today());
            $this->render('task-details', $details + ['taskEditor' => $editor]);
            return;
        }
        $this->render('project-board', [
            'pageTitle' => $editor['editorTitle'],
            'workspaceSection' => '/projects',
            'project' => $board['project'],
            'stage' => $board['stage'],
            'stages' => $board['stages'],
            'today' => $this->today()->format('Y-m-d'),
            'columns' => $this->tasks->boardColumns($board['projectId'], $board['stage']),
            'access' => $access,
            'taskEditor' => $editor,
        ]);
    }

    private function managerId(?int $projectId): ?int
    {
        return $projectId === null ? null : $this->projects->find($projectId)?->managerId;
    }

    private function requireProjectManagement(?int $managerId): bool
    {
        if ($this->workspaceAccess()->canManageProject($managerId)) {
            return true;
        }
        $this->respondError('Tylko kierownik projektu lub administrator może edytować zadanie.', 403);
        return false;
    }

    private function notFound(): void
    {
        http_response_code(404);
        $this->render('not-found', ['pageTitle' => 'Nie znaleziono zadania', 'workspaceSection' => '/tasks']);
    }
}
