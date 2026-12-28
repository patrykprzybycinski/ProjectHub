<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/repositories/ProjectRepository.php';
require_once dirname(__DIR__) . '/repositories/TaskRepository.php';

final class ProjectController extends AppController
{
    private const DEADLINE_FILTERS = [
        'overdue' => 'Po terminie', 'week' => 'Najbliższe 7 dni', 'month' => 'Najbliższe 30 dni', 'none' => 'Bez terminu',
    ];
    private const PROGRESS_FILTERS = ['empty' => 'Bez zadań', 'open' => 'Z otwartymi zadaniami', 'done' => 'Wszystkie zadania ukończone'];

    public function __construct(
        private ProjectRepository $projects,
        private TaskRepository $tasks,
    ) {
    }

    public function index(): void
    {
        $this->projectList();
    }

    private function projectList(?array $projectEditor = null, ?Project $cancelProject = null): void
    {
        $today = $this->today();
        $options = [
            'status' => Project::STATUSES,
            'priority' => Project::PRIORITIES,
            'deadline' => self::DEADLINE_FILTERS,
            'client' => $this->projects->clientOptions(),
            'manager' => $this->projects->managerOptions(),
            'progress' => self::PROGRESS_FILTERS,
        ];
        $filters = [];
        foreach ($options as $name => $choices) {
            $value = $_GET[$name] ?? '';
            $filters[$name] = is_string($value) && isset($choices[$value]) ? $value : '';
        }
        $search = $_GET['q'] ?? '';
        $filters['q'] = is_string($search) && preg_match('/\A[^\x00]{0,150}\z/u', $search) === 1 ? trim($search) : '';

        $this->render('projects', [
            'pageTitle' => 'Projekty',
            'workspaceSection' => '/projects',
            'projectCards' => $this->projects->overview($filters, $today),
            'filters' => $filters,
            'filterOptions' => $options,
            'hasFilters' => count(array_filter($filters, static fn (string $value): bool => $value !== '')) > 0,
            'today' => $today->format('Y-m-d'),
            'projectEditor' => $projectEditor,
            'cancelProject' => $cancelProject,
            'access' => $this->workspaceAccess(),
        ]);
    }

    public function show(int $id): void
    {
        $project = $this->projects->find($id);
        if ($project === null) {
            $this->notFound();
            return;
        }
        $this->projectDetails($project);
    }

    private function projectDetails(Project $project, ?array $projectEditor = null): void
    {
        $id = $project->getId();
        $this->render('project', [
            'pageTitle' => $project->getTitle(),
            'workspaceSection' => '/projects',
            'project' => $project,
            'tasks' => $this->tasks->findAll($id),
            'stages' => $this->projects->stages($id),
            'today' => $this->today()->format('Y-m-d'),
            'members' => $this->projects->members($id),
            'projectEditor' => $projectEditor,
            'canManageProject' => $this->workspaceAccess()->canManageProject($project->managerId),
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

        $this->render('project-board', [
            'pageTitle' => $stages[$stage]['name'] . ' · ' . $project->getTitle(),
            'workspaceSection' => '/projects',
            'project' => $project,
            'stage' => $stage,
            'stages' => $stages,
            'today' => $this->today()->format('Y-m-d'),
            'columns' => $this->tasks->boardColumns($id, $stage),
            'access' => $this->workspaceAccess(),
        ]);
    }

    public function moveTask(int $id, int $stage, int $taskId): void
    {
        if (!$this->requireCsrf()) {
            return;
        }
        $status = $_POST['status'] ?? null;
        if (!is_string($status) || !isset(Task::STATUSES[$status])) {
            $this->respondError('Wybierz prawidłowy status zadania.', 422);
            return;
        }
        $project = $this->projects->find($id);
        $task = $this->tasks->find($taskId);
        if ($project === null || $task === null || $task->projectId !== $id || $task->stage !== $stage) {
            $this->notFound();
            return;
        }
        if (!$this->workspaceAccess()->canMoveTask($project->managerId, $task->assignees)) {
            $this->respondError('Nie masz uprawnień do przeniesienia tego zadania.', 403);
            return;
        }
        $title = $this->tasks->moveOnBoard($id, $stage, $taskId, $status);
        if ($title === null) {
            $this->notFound();
            return;
        }
        $message = 'Przeniesiono zadanie „' . $title . '” do kolumny „' . Task::STATUSES[$status] . '”.';
        if ($this->wantsJson()) {
            $this->respondJson(['taskId' => $taskId, 'status' => $status, 'message' => $message]);
            return;
        }
        $this->redirectWithSuccess('/projects/' . $id . '/stages/' . $stage, $message);
    }

    public function create(): void
    {
        $this->form();
    }

    public function edit(int $id): void
    {
        $project = $this->manageableProject($id);
        if ($project === null) {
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
        if (!$this->requireCsrf()) {
            return;
        }
        $existing = $id === null ? null : $this->manageableProject($id);
        if ($id !== null && $existing === null) {
            return;
        }
        $defaults = $this->projectDefaults($existing);
        $values = [];
        try {
            $values = $this->projectValues($defaults, $id === null && $defaults['manager_id'] !== '');
            $this->validateWorkflow($values);
            $managerId = $values['manager_id'] === '' ? null : (int) $values['manager_id'];
            $project = new Project(
                $id,
                $values['title'],
                $values['description'] === '' ? null : $values['description'],
                $values['status'],
                startDate: $values['start_date'] === '' ? null : $values['start_date'],
                dueDate: $values['due_date'] === '' ? null : $values['due_date'],
                managerId: $managerId,
                client: $values['client'] === '' ? null : $values['client'],
                priority: $values['priority'],
                code: (int) $values['code'],
            );
            if ($id === null) {
                $this->projects->save($project, $values['stages'], $values['members']);
            } elseif (!$this->projects->update($project, $values['stages'], $values['members'])) {
                $this->notFound();
                return;
            }
        } catch (InvalidArgumentException $exception) {
            http_response_code(422);
            $this->form($existing, $exception->getMessage(), $values + $defaults);
            return;
        } catch (PDOException $exception) {
            $error = match ($exception->getCode()) {
                '23503' => 'Jedno z wybranych kont już nie istnieje.',
                '23505' => 'Ten kod projektu jest już zajęty. Wpisz inny kod.',
                default => null,
            };
            if ($error === null) {
                throw $exception;
            }
            http_response_code(422);
            $this->form($existing, $error, $values + $defaults);
            return;
        }
        $this->redirectWithSuccess('/projects/' . $project->getId(), $id === null ? 'Dodano projekt.' : 'Zapisano zmiany projektu.');
    }

    public function delete(int $id): void
    {
        if (!$this->requireCsrf() || $this->manageableProject($id) === null) {
            return;
        }
        if (!$this->projects->delete($id)) {
            $this->notFound();
            return;
        }
        $this->redirectWithSuccess('/projects', 'Usunięto projekt.');
    }

    public function confirmCancel(int $id): void
    {
        $project = $this->manageableProject($id);
        if ($project === null) {
            return;
        }
        if ($project->getStatus() === 'cancelled') {
            header('Location: /projects', true, 303);
            return;
        }
        $this->projectList(cancelProject: $project);
    }

    public function cancel(int $id): void
    {
        if (!$this->requireCsrf() || $this->manageableProject($id) === null) {
            return;
        }
        if (!$this->projects->cancel($id)) {
            $this->notFound();
            return;
        }
        $this->redirectWithSuccess('/projects', 'Anulowano projekt.');
    }

    private function projectDefaults(?Project $project): array
    {
        $id = $project?->getId();
        $stages = $id === null
            ? array_map(static fn (string $name): array => ['name' => $name, 'dueDate' => null], Project::DEFAULT_STAGES)
            : $this->projects->stages($id);

        return [
            'title' => $project?->getTitle() ?? '',
            'description' => $project?->getDescription() ?? '',
            'status' => $project?->getStatus() ?? 'planned',
            'start_date' => $project?->startDate ?? '',
            'due_date' => $project?->dueDate ?? '',
            'manager_id' => (string) ($project === null
                ? $this->workspaceAccess()->managerForNewProject(null)
                : $project->managerId),
            'client' => $project?->client ?? '',
            'priority' => $project?->priority ?? 'normal',
            'code' => $project?->code === null ? '' : Project::formatCode($project->code),
            'stages' => $stages,
            'members' => $id === null ? [] : array_map('intval', array_keys($this->projects->members($id))),
        ];
    }

    private function projectValues(array $defaults, bool $managerLocked): array
    {
        $values = [];
        $fieldDefaults = array_diff_key($defaults, ['stages' => true, 'members' => true]);
        $fieldDefaults['title'] = $_POST['name'] ?? $fieldDefaults['title'];
        foreach ($fieldDefaults as $field => $default) {
            $value = $field === 'manager_id' && $managerLocked ? $default : ($_POST[$field] ?? $default);
            if (!is_string($value)) {
                throw new InvalidArgumentException('Nieprawidłowy format danych formularza.');
            }
            $values[$field] = trim($value);
        }
        $currentStages = $defaults['stages'];
        $stages = $_POST['stages'] ?? [];
        $members = $_POST['members'] ?? (array_key_exists('manager_id', $_POST) ? [] : $defaults['members']);
        $stageDates = $_POST['stage_dates'] ?? [];
        $stageCount = filter_var(
            $_POST['stage_count'] ?? count($currentStages),
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => Project::MAX_STAGES]],
        );
        if ($stageCount === false) {
            throw new InvalidArgumentException('Wybierz od 1 do ' . Project::MAX_STAGES . ' etapów.');
        }
        if (!is_array($stages) || !is_array($members) || !is_array($stageDates)) {
            throw new InvalidArgumentException('Nieprawidłowy format etapów lub zespołu.');
        }
        $values['stages'] = [];
        for ($position = 1; $position <= $stageCount; $position++) {
            $name = $stages[$position] ?? $currentStages[$position]['name'] ?? Project::DEFAULT_STAGES[$position] ?? '';
            $date = $stageDates[$position] ?? $currentStages[$position]['dueDate'] ?? '';
            $date = is_string($date) ? trim($date) : 'invalid';
            $values['stages'][$position] = [
                'name' => is_string($name) ? trim($name) : '',
                'dueDate' => $date === '' ? null : $date,
            ];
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
        if (preg_match('/\A(?:[0-9]{5}|[1-9][0-9]{5})\z/', $values['code']) !== 1 || $values['code'] === '00000') {
            throw new InvalidArgumentException('Podaj kod od 00001 do 999999.');
        }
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
        $clientLength = preg_match_all('/./us', $values['client']);
        if ($clientLength === false || $clientLength > 150 || str_contains($values['client'], "\0")) {
            throw new InvalidArgumentException('Nazwa klienta może mieć maksymalnie 150 znaków.');
        }
        if (!isset(Project::PRIORITIES[$values['priority']])) {
            throw new InvalidArgumentException('Wybierz priorytet projektu.');
        }
        foreach ($values['stages'] as $position => ['name' => $name, 'dueDate' => $date]) {
            $length = preg_match_all('/./us', $name);
            if ($length === false || $length < 1 || $length > 80 || str_contains($name, "\0")) {
                throw new InvalidArgumentException('Każda nazwa etapu musi mieć od 1 do 80 znaków.');
            }
            if ($date !== null && (!$this->isValidDate($date)
                || ($values['start_date'] !== '' && $date < $values['start_date'])
                || ($values['due_date'] !== '' && $date > $values['due_date']))) {
                throw new InvalidArgumentException('Termin etapu ' . $position . ' musi mieścić się w harmonogramie projektu.');
            }
        }
    }

    private function form(?Project $project = null, ?string $error = null, array $values = []): void
    {
        $projectId = $project?->getId();
        if ($values === []) {
            $values = $this->projectDefaults($project);
            if ($projectId === null) {
                $suggestion = $this->projects->firstAvailableCode();
                $values['code'] = $suggestion === null ? '' : Project::formatCode($suggestion);
            }
        }
        $fromList = $project === null || ($_GET['from'] ?? null) === 'list';
        $editor = [
            'editorTitle' => $projectId === null ? 'Nowy projekt' : 'Edycja projektu',
            'projectId' => $projectId,
            'returnUrl' => $fromList ? '/projects' : '/projects/' . $projectId,
            'action' => $projectId === null ? '/projects' : '/projects/' . $projectId . '/update' . ($fromList ? '?from=list' : ''),
            'users' => $this->projects->availableUsers(),
            'managerLocked' => $project === null && $this->workspaceAccess()->managerForNewProject(null) !== null,
            'values' => $values,
            'error' => $error,
        ];
        if ($fromList) {
            $this->projectList($editor);
        } else {
            $this->projectDetails($project, $editor);
        }
    }

    private function manageableProject(int $id): ?Project
    {
        $project = $this->projects->find($id);
        if ($project === null) {
            $this->notFound();
            return null;
        }
        if (!$this->workspaceAccess()->canManageProject($project->managerId)) {
            $this->respondError('Tylko kierownik tego projektu lub administrator może nim zarządzać.', 403);
            return null;
        }
        return $project;
    }

    private function notFound(): void
    {
        if ($this->wantsJson()) {
            $this->respondError('Nie znaleziono projektu, etapu lub zadania.', 404);
            return;
        }
        http_response_code(404);
        $this->render('not-found', ['pageTitle' => 'Nie znaleziono projektu', 'workspaceSection' => '/projects']);
    }
}
