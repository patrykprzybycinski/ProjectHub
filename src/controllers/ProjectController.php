<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/repositories/ProjectRepository.php';
require_once dirname(__DIR__) . '/repositories/TaskRepository.php';

final class ProjectController extends AppController
{
    public function __construct(
        private ProjectRepository $projects,
        private TaskRepository $tasks,
    ) {
    }

    public function index(): void
    {
        $this->render('projects', [
            'pageTitle' => 'Projekty',
            'workspaceSection' => '/projects',
            'projects' => $this->projects->findAll(),
        ]);
    }

    public function show(int $id): void
    {
        $project = $this->projects->find($id);
        if ($project === null) {
            $this->notFound();
            return;
        }
        $this->render('project', [
            'pageTitle' => $project->getTitle(),
            'workspaceSection' => '/projects',
            'project' => $project,
            'tasks' => $this->tasks->findAll($id),
            'stages' => $this->projects->stages($id),
            'members' => $this->projects->members($id),
        ]);
    }

    public function board(int $id, int $stage): void
    {
        $project = $this->projects->find($id);
        $stages = $this->projects->stages($id);
        if ($project === null || !isset($stages[$stage])) {
            $this->notFound();
            return;
        }

        $columns = array_fill_keys(array_keys(Task::STATUSES), []);
        foreach ($this->tasks->findAll($id, $stage) as $task) {
            $columns[$task->status][] = $task;
        }

        $this->render('project-board', [
            'pageTitle' => $stages[$stage] . ' · ' . $project->getTitle(),
            'workspaceSection' => '/projects',
            'project' => $project,
            'stage' => $stage,
            'stages' => $stages,
            'columns' => $columns,
        ]);
    }

    public function moveTask(int $id, int $stage, int $taskId): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }
        $status = $_POST['status'] ?? null;
        if (!is_string($status) || !isset(Task::STATUSES[$status])) {
            http_response_code(422);
            echo 'Wybierz prawidłowy status zadania.';
            return;
        }
        if (!$this->tasks->moveOnBoard($id, $stage, $taskId, $status)) {
            $this->notFound();
            return;
        }
        if (($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json') {
            http_response_code(204);
            return;
        }
        header('Location: /projects/' . $id . '/stages/' . $stage, true, 303);
    }

    public function create(): void
    {
        $this->form();
    }

    public function edit(int $id): void
    {
        $project = $this->projects->find($id);
        if ($project === null) {
            $this->notFound();
            return;
        }
        $this->form($project);
    }

    public function store(): void
    {
        $this->persist();
    }

    public function update(int $id): void
    {
        $this->persist($id);
    }

    private function persist(?int $id = null): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }
        $existing = $id === null ? null : $this->projects->find($id);
        if ($id !== null && $existing === null) {
            $this->notFound();
            return;
        }
        $values = [];
        try {
            $values = $this->projectValues($existing);
            $managerId = $values['manager_id'] === '' ? null : (int) $values['manager_id'];
            $project = new Project(
                $id,
                $values['title'],
                $values['description'] === '' ? null : $values['description'],
                $values['status'],
                startDate: $values['start_date'] === '' ? null : $values['start_date'],
                dueDate: $values['due_date'] === '' ? null : $values['due_date'],
                managerId: $managerId,
            );
            $this->validateWorkflow($values);
            if ($id === null) {
                $this->projects->save($project, $values['stages'], $values['members']);
            } elseif (!$this->projects->update($project, $values['stages'], $values['members'])) {
                $this->notFound();
                return;
            }
        } catch (InvalidArgumentException $exception) {
            http_response_code(422);
            $this->form(null, $exception->getMessage(), $values, $id);
            return;
        } catch (PDOException $exception) {
            if ($exception->getCode() !== '23503') {
                throw $exception;
            }
            http_response_code(422);
            $this->form(null, 'Jedno z wybranych kont już nie istnieje.', $values, $id);
            return;
        }
        header('Location: /projects/' . $project->getId(), true, 303);
    }

    public function delete(int $id): void
    {
        if (!$this->verifyCsrf()) {
            return;
        }
        if (!$this->projects->delete($id)) {
            $this->notFound();
            return;
        }
        header('Location: /projects', true, 303);
    }

    private function projectValues(?Project $existing): array
    {
        $defaults = ['title' => $_POST['name'] ?? '', 'description' => '', 'status' => 'planned',
            'start_date' => $existing?->startDate ?? '', 'due_date' => $existing?->dueDate ?? '',
            'manager_id' => (string) $existing?->managerId];
        $values = [];
        foreach ($defaults as $field => $default) {
            $value = $_POST[$field] ?? $default;
            if (!is_string($value)) {
                throw new InvalidArgumentException('Nieprawidłowy format danych formularza.');
            }
            $values[$field] = trim($value);
        }
        $projectId = $existing?->getId();
        $stages = $_POST['stages'] ?? ($projectId === null ? Project::DEFAULT_STAGES : $this->projects->stages($projectId));
        $members = $_POST['members'] ?? (array_key_exists('manager_id', $_POST) || $projectId === null
            ? [] : array_keys($this->projects->members($projectId)));
        if (!is_array($stages) || !is_array($members)) {
            throw new InvalidArgumentException('Nieprawidłowy format etapów lub zespołu.');
        }
        $values['stages'] = [];
        foreach (Project::DEFAULT_STAGES as $position => $label) {
            $name = $stages[$position] ?? $label;
            $values['stages'][$position] = is_string($name) ? trim($name) : '';
        }
        $values['members'] = [];
        foreach ($members as $member) {
            $userId = filter_var($member, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($userId === false) {
                throw new InvalidArgumentException('Wybierz osoby z listy użytkowników.');
            }
            $values['members'][] = $userId;
        }
        return $values;
    }

    private function validateWorkflow(array $values): void
    {
        foreach (['start_date', 'due_date'] as $field) {
            if ($values[$field] !== '' && !$this->isValidDate($values[$field])) {
                throw new InvalidArgumentException('Podaj prawidłowe daty projektu.');
            }
        }
        if ($values['start_date'] !== '' && $values['due_date'] !== '' && $values['start_date'] > $values['due_date']) {
            throw new InvalidArgumentException('Termin projektu musi przypadać w dniu rozpoczęcia lub później.');
        }
        if ($values['manager_id'] !== '' && !filter_var($values['manager_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])) {
            throw new InvalidArgumentException('Wybierz kierownika projektu z listy.');
        }
        foreach ($values['stages'] as $name) {
            $length = preg_match_all('/./us', $name);
            if ($length === false || $length < 1 || $length > 80 || str_contains($name, "\0")) {
                throw new InvalidArgumentException('Każda nazwa etapu musi mieć od 1 do 80 znaków.');
            }
        }
    }

    private function form(?Project $project = null, ?string $error = null, array $values = [], ?int $id = null): void
    {
        $projectId = $project?->getId() ?? $id;
        $this->render('project-create', [
            'pageTitle' => $projectId === null ? 'Nowy projekt' : 'Edycja projektu',
            'workspaceSection' => '/projects',
            'projectId' => $projectId,
            'users' => $this->projects->availableUsers(),
            'values' => $values + [
                'title' => $project?->getTitle() ?? '',
                'description' => $project?->getDescription() ?? '',
                'status' => $project?->getStatus() ?? 'planned',
                'start_date' => $project?->startDate ?? '',
                'due_date' => $project?->dueDate ?? '',
                'manager_id' => (string) $project?->managerId,
                'stages' => $projectId === null ? Project::DEFAULT_STAGES : $this->projects->stages($projectId),
                'members' => $projectId === null ? [] : array_keys($this->projects->members($projectId)),
            ],
            'error' => $error,
        ]);
    }

    private function verifyCsrf(): bool
    {
        $token = $_POST['csrf_token'] ?? null;
        if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            header('Content-Type: text/plain; charset=UTF-8');
            echo 'Formularz wygasł. Otwórz go ponownie i spróbuj jeszcze raz.';
            return false;
        }
        return true;
    }

    private function notFound(): void
    {
        http_response_code(404);
        $this->render('not-found', ['pageTitle' => 'Nie znaleziono projektu', 'workspaceSection' => '/projects']);
    }
}
