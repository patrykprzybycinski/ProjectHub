<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/Project.php';

final class ProjectRepository
{
    private const SELECT_PROJECTS = 'SELECT id, title, description, status, created_at, updated_at,
                                            start_date, due_date, manager_id, client, priority, code FROM projects';

    public function __construct(private PDO $database)
    {
    }

    /** @return list<Project> */
    public function findAll(?string $title = null): array
    {
        $filter = $title === null ? '' : ' WHERE strpos(lower(projects.title), lower(:title)) > 0';
        $statement = $this->database->prepare(self::SELECT_PROJECTS . $filter . ' ORDER BY created_at DESC, id DESC');
        $statement->execute($title === null ? [] : ['title' => $title]);
        return array_map($this->mapRowToProject(...), $statement->fetchAll());
    }

    /** @return list<array{project: Project, manager: ?string, stages: int, scheduledStages: int, totalTasks: int, doneTasks: int}> */
    public function overview(string $search, string $status): array
    {
        $statement = $this->database->prepare(
            "SELECT p.*, manager.email AS manager_email,
                    stages.total AS stage_count, stages.scheduled AS scheduled_stages,
                    tasks.total AS task_count, tasks.done AS done_tasks
             FROM projects p
             LEFT JOIN users manager ON manager.id = p.manager_id
             CROSS JOIN LATERAL (
                 SELECT count(*) AS total, count(due_date) AS scheduled
                 FROM project_stages WHERE project_id = p.id
             ) stages
             CROSS JOIN LATERAL (
                 SELECT count(*) AS total, count(*) FILTER (WHERE status = 'done') AS done
                 FROM tasks WHERE project_id = p.id
             ) tasks
             WHERE (:status_filter = '' OR p.status = :status)
               AND strpos(lower(concat_ws(' ', p.title, p.client, '#' || p.code::text, manager.email)), lower(:search)) > 0
             ORDER BY CASE p.status WHEN 'active' THEN 0 WHEN 'planned' THEN 1 ELSE 2 END,
                      p.due_date NULLS LAST, p.id DESC",
        );
        $statement->execute(['status_filter' => $status, 'status' => $status, 'search' => $search]);

        return array_map(fn (array $row): array => [
            'project' => $this->mapRowToProject($row),
            'manager' => $row['manager_email'],
            'stages' => (int) $row['stage_count'],
            'scheduledStages' => (int) $row['scheduled_stages'],
            'totalTasks' => (int) $row['task_count'],
            'doneTasks' => (int) $row['done_tasks'],
        ], $statement->fetchAll());
    }

    public function find(int $id): ?Project
    {
        $statement = $this->database->prepare(
            self::SELECT_PROJECTS . ' WHERE id = :id',
        );
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : $this->mapRowToProject($row);
    }

    /** @return list<Project> */
    public function findActive(): array
    {
        $statement = $this->database->query(
            self::SELECT_PROJECTS . " WHERE status = 'active' ORDER BY due_date NULLS LAST, id DESC",
        );
        return array_map($this->mapRowToProject(...), $statement->fetchAll());
    }

    public function save(Project $project, array $stages, array $memberIds): void
    {
        if ($project->getId() !== null) {
            throw new InvalidArgumentException('Projekt jest już zapisany.');
        }
        $statement = $this->database->prepare(
            'INSERT INTO projects (title, description, status, start_date, due_date, manager_id, client, priority)
             VALUES (:title, :description, :status, :start_date, :due_date, :manager_id, :client, :priority)
             RETURNING id, created_at, updated_at',
        );
        $row = $this->persistWorkflow($statement, $this->projectFields($project), $stages, $memberIds);
        $project->setPersistenceData(
            (int) $row['id'],
            new DateTimeImmutable($row['created_at']),
            new DateTimeImmutable($row['updated_at']),
        );
    }

    public function update(Project $project, array $stages, array $memberIds): bool
    {
        if ($project->getId() === null) {
            throw new InvalidArgumentException('Nie można zaktualizować projektu bez id.');
        }
        $statement = $this->database->prepare(
            'UPDATE projects SET title = :title, description = :description,
                 status = :status, start_date = :start_date, due_date = :due_date,
                 manager_id = :manager_id, client = :client, priority = :priority, updated_at = CURRENT_TIMESTAMP
             WHERE id = :id RETURNING id, created_at, updated_at',
        );
        $row = $this->persistWorkflow(
            $statement,
            $this->projectFields($project) + ['id' => $project->getId()],
            $stages,
            $memberIds,
        );
        if ($row === false) {
            return false;
        }
        $project->setPersistenceData(
            $project->getId(),
            new DateTimeImmutable($row['created_at']),
            new DateTimeImmutable($row['updated_at']),
        );
        return true;
    }

    public function delete(int $id): bool
    {
        $statement = $this->database->prepare('DELETE FROM projects WHERE id = :id');
        $statement->execute(['id' => $id]);
        return $statement->rowCount() > 0;
    }

    /** @return array<int, array{name: string, dueDate: ?string}> */
    public function stages(int $projectId): array
    {
        $statement = $this->database->prepare(
            'SELECT position, name, due_date FROM project_stages WHERE project_id = :id ORDER BY position',
        );
        $statement->execute(['id' => $projectId]);

        $stages = [];
        foreach ($statement as $row) {
            $stages[(int) $row['position']] = ['name' => $row['name'], 'dueDate' => $row['due_date']];
        }
        return $stages;
    }

    public function members(int $projectId): array
    {
        $statement = $this->database->prepare(
            'SELECT users.id, users.email FROM project_members
             JOIN users ON users.id = project_members.user_id
             WHERE project_members.project_id = :id ORDER BY users.email',
        );
        $statement->execute(['id' => $projectId]);
        return $statement->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function availableUsers(): array
    {
        return $this->database->query('SELECT id, email FROM users ORDER BY email')->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function taskOptions(): array
    {
        $options = [];
        $stages = $this->database->query('SELECT project_id, position, name FROM project_stages ORDER BY position');
        foreach ($stages as $stage) {
            $options[$stage['project_id']]['stages'][$stage['position']] = $stage['name'];
        }
        $members = $this->database->query(
            'SELECT project_id, users.id, users.email FROM project_members
             JOIN users ON users.id = project_members.user_id ORDER BY users.email',
        );
        foreach ($members as $member) {
            $options[$member['project_id']]['members'][$member['id']] = $member['email'];
        }
        return $options;
    }

    private function projectFields(Project $project): array
    {
        return [
            'title' => $project->getTitle(),
            'description' => $project->getDescription(),
            'status' => $project->getStatus(),
            'start_date' => $project->startDate,
            'due_date' => $project->dueDate,
            'manager_id' => $project->managerId,
            'client' => $project->client,
            'priority' => $project->priority,
        ];
    }

    private function persistWorkflow(PDOStatement $statement, array $fields, array $stages, array $memberIds): array|false
    {
        $this->database->beginTransaction();
        try {
            $statement->execute($fields);
            $row = $statement->fetch();
            if ($row !== false) {
                $projectId = (int) $row['id'];
                $removeStages = $this->database->prepare(
                    'DELETE FROM project_stages WHERE project_id = :project AND position > :last',
                );
                try {
                    $removeStages->execute(['project' => $projectId, 'last' => count($stages)]);
                } catch (PDOException $exception) {
                    if ($exception->getCode() !== '23503') {
                        throw $exception;
                    }
                    throw new InvalidArgumentException(
                        'Przenieś zadania z usuwanych etapów, zanim zmniejszysz ich liczbę.',
                        previous: $exception,
                    );
                }

                $stage = $this->database->prepare(
                    'INSERT INTO project_stages (project_id, position, name, due_date)
                     VALUES (:project, :position, :name, :due_date)
                     ON CONFLICT (project_id, position) DO UPDATE SET name = EXCLUDED.name, due_date = EXCLUDED.due_date',
                );
                foreach ($stages as $position => $details) {
                    $stage->execute([
                        'project' => $projectId, 'position' => $position, 'name' => $details['name'],
                        'due_date' => $details['dueDate'],
                    ]);
                }

                if ($fields['manager_id'] !== null) {
                    $memberIds[] = $fields['manager_id'];
                }
                $memberIds = array_unique($memberIds);
                $this->database->prepare(
                    'DELETE FROM project_members WHERE project_id = :project AND NOT (user_id = ANY(CAST(:members AS bigint[])))',
                )->execute(['project' => $projectId, 'members' => '{' . implode(',', $memberIds) . '}']);
                $member = $this->database->prepare(
                    'INSERT INTO project_members (project_id, user_id) VALUES (:project, :user) ON CONFLICT DO NOTHING',
                );
                foreach ($memberIds as $userId) {
                    $member->execute(['project' => $projectId, 'user' => $userId]);
                }
            }
            $this->database->commit();
            return $row;
        } catch (Throwable $exception) {
            $this->database->rollBack();
            throw $exception;
        }
    }

    private function mapRowToProject(array $row): Project
    {
        return new Project(
            (int) $row['id'],
            $row['title'],
            $row['description'],
            $row['status'],
            new DateTimeImmutable($row['created_at']),
            new DateTimeImmutable($row['updated_at']),
            $row['start_date'],
            $row['due_date'],
            $row['manager_id'] === null ? null : (int) $row['manager_id'],
            $row['client'],
            $row['priority'],
            (int) $row['code'],
        );
    }
}
