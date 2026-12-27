<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/Task.php';
require_once dirname(__DIR__) . '/models/TimeEntry.php';
require_once __DIR__ . '/UserRepository.php';

final class TaskRepository
{
    private const SELECT_TASKS = 'SELECT tasks.id, tasks.project_id, tasks.title, tasks.status, tasks.due_date,
                                        tasks.stage, tasks.description, tasks.start_date, tasks.estimate_hours,
                                        tasks.priority, projects.title AS project_title, assignees.members,
                                        (SELECT COALESCE(SUM(minutes), 0) FROM time_entries WHERE task_id = tasks.id) AS logged_minutes
                                 FROM tasks
                                 LEFT JOIN projects ON projects.id = tasks.project_id
                                 CROSS JOIN LATERAL (
                                     SELECT json_agg(json_build_object(\'id\', users.id, \'name\', ' . UserRepository::DISPLAY_LABEL_SQL . ')
                                                     ORDER BY lower(users.display_name) NULLS LAST, users.id) AS members
                                     FROM task_assignees
                                     JOIN users ON users.id = task_assignees.user_id
                                     WHERE task_assignees.task_id = tasks.id
                                 ) assignees';

    public function __construct(private PDO $database)
    {
    }

    /** @return list<Task> */
    public function findAll(?int $projectId = null, ?int $stage = null, ?int $assigneeId = null, ?string $title = null): array
    {
        $filters = [];
        $parameters = [];
        if ($projectId !== null) {
            $filters[] = 'tasks.project_id = :project_id';
            $parameters['project_id'] = $projectId;
            if ($stage !== null) {
                $filters[] = 'tasks.stage = :stage';
                $parameters['stage'] = $stage;
            }
        }
        if ($assigneeId !== null) {
            $filters[] = 'EXISTS (SELECT 1 FROM task_assignees WHERE task_id = tasks.id AND user_id = :assignee_id)';
            $parameters['assignee_id'] = $assigneeId;
        }
        if ($title !== null) {
            $filters[] = 'strpos(lower(tasks.title), lower(:title)) > 0';
            $parameters['title'] = $title;
        }
        $sql = self::SELECT_TASKS
            . ($filters === [] ? '' : ' WHERE ' . implode(' AND ', $filters))
            . " ORDER BY (tasks.status = 'done'), tasks.due_date NULLS LAST, tasks.id DESC";
        $statement = $this->database->prepare($sql);
        $statement->execute($parameters);

        return array_map($this->mapRow(...), $statement->fetchAll());
    }

    public function find(int $id): ?Task
    {
        $statement = $this->database->prepare(self::SELECT_TASKS . ' WHERE tasks.id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : $this->mapRow($row);
    }

    public function boardColumns(int $projectId, int $stage): array
    {
        $columns = array_fill_keys(array_keys(Task::STATUSES), []);
        foreach ($this->findAll($projectId, $stage) as $task) {
            $columns[$task->status][] = $task;
        }
        return $columns;
    }

    public function assignedProjectOptions(int $userId): array
    {
        $statement = $this->database->prepare(
            'SELECT id, title FROM projects
             WHERE EXISTS (SELECT 1 FROM task_assignees WHERE project_id = projects.id AND user_id = :user_id)
             ORDER BY lower(title), id',
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function create(array $fields, array $assigneeIds): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO tasks (title, status, project_id, due_date, stage, description, start_date, estimate_hours, priority)
             VALUES (:title, :status, :project_id, :due_date, :stage, :description, :start_date, :estimate_hours, :priority)
             RETURNING id',
        );
        $this->persist($statement, $fields, $assigneeIds);
    }

    /** @return list<Task> */
    public function findUpcoming(string $today): array
    {
        $statement = $this->database->prepare(
            self::SELECT_TASKS . " WHERE tasks.status <> 'done' AND tasks.due_date > :today
             ORDER BY tasks.due_date, tasks.id LIMIT 5",
        );
        $statement->execute(['today' => $today]);
        return array_map($this->mapRow(...), $statement->fetchAll());
    }

    /** @return list<Task> */
    public function findDueOn(string $date): array
    {
        $statement = $this->database->prepare(
            self::SELECT_TASKS . " WHERE tasks.due_date = :date
             ORDER BY (tasks.status = 'done'), tasks.id",
        );
        $statement->execute(['date' => $date]);
        return array_map($this->mapRow(...), $statement->fetchAll());
    }

    public function assignedWorkSummary(int $userId, string $date): array
    {
        $statement = $this->database->prepare(
            "SELECT tasks.id, tasks.title, tasks.due_date,
                    count(*) OVER () AS open_count,
                    count(*) FILTER (WHERE tasks.due_date = day.today) OVER () AS due_today
             FROM task_assignees JOIN tasks ON tasks.id = task_assignees.task_id
             LEFT JOIN projects ON projects.id = tasks.project_id
             CROSS JOIN (SELECT CAST(:today AS date) AS today) day
             WHERE task_assignees.user_id = :user_id AND tasks.status <> 'done'
               AND projects.status IS DISTINCT FROM 'cancelled'
             ORDER BY CASE WHEN tasks.due_date <= day.today THEN 0 WHEN tasks.due_date IS NULL THEN 1 ELSE 2 END,
                      tasks.due_date NULLS LAST, tasks.id DESC
             LIMIT 3",
        );
        $statement->execute(['user_id' => $userId, 'today' => $date]);
        $items = $statement->fetchAll();
        return [
            'open' => (int) ($items[0]['open_count'] ?? 0),
            'dueToday' => (int) ($items[0]['due_today'] ?? 0),
            'items' => $items,
        ];
    }

    public function update(int $id, array $fields, array $assigneeIds): bool
    {
        $statement = $this->database->prepare(
            'UPDATE tasks SET title = :title, status = :status, project_id = :project_id, due_date = :due_date,
                 stage = :stage, description = :description, start_date = :start_date,
                 estimate_hours = :estimate_hours, priority = :priority
             WHERE id = :id RETURNING id',
        );
        return $this->persist($statement, ['id' => $id] + $fields, $assigneeIds);
    }

    private function persist(PDOStatement $statement, array $fields, array $assigneeIds): bool
    {
        $this->database->beginTransaction();
        try {
            $statement->execute($fields);
            $taskId = $statement->fetchColumn();
            if ($taskId !== false) {
                $this->database->prepare('DELETE FROM task_assignees WHERE task_id = :task')->execute(['task' => $taskId]);
                if ($assigneeIds !== []) {
                    $assign = $this->database->prepare(
                        'INSERT INTO task_assignees (task_id, project_id, user_id) VALUES (:task, :project, :member)',
                    );
                    foreach ($assigneeIds as $assigneeId) {
                        $assign->execute(['task' => $taskId, 'project' => $fields['project_id'], 'member' => $assigneeId]);
                    }
                }
            }
            $this->database->commit();
            return $taskId !== false;
        } catch (Throwable $exception) {
            $this->database->rollBack();
            throw $exception;
        }
    }

    public function moveOnBoard(int $projectId, int $stage, int $taskId, string $status): ?string
    {
        $statement = $this->database->prepare(
            'UPDATE tasks SET status = :status WHERE id = :id AND project_id = :project AND stage = :stage RETURNING title',
        );
        $statement->execute(['status' => $status, 'id' => $taskId, 'project' => $projectId, 'stage' => $stage]);
        $title = $statement->fetchColumn();
        return $title === false ? null : $title;
    }

    private function mapRow(array $row): Task
    {
        return new Task(
            (int) $row['id'],
            $row['project_id'] === null ? null : (int) $row['project_id'],
            $row['project_title'],
            $row['title'],
            $row['status'],
            $row['due_date'] === null ? null : new DateTimeImmutable($row['due_date']),
            $row['stage'] === null ? null : (int) $row['stage'],
            array_column(json_decode($row['members'] ?? '[]', true, flags: JSON_THROW_ON_ERROR), 'name', 'id'),
            $row['description'],
            $row['start_date'] === null ? null : new DateTimeImmutable($row['start_date']),
            $row['estimate_hours'] === null ? null : (string) $row['estimate_hours'],
            $row['priority'],
            (int) $row['logged_minutes'],
        );
    }
}
