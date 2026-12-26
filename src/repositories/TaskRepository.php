<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/Task.php';

final class TaskRepository
{
    private const SELECT_TASKS = 'SELECT tasks.id, tasks.project_id, tasks.title, tasks.status, tasks.due_date,
                                        tasks.stage, tasks.assignee_id, users.email AS assignee_email,
                                        projects.title AS project_title
                                 FROM tasks
                                 LEFT JOIN projects ON projects.id = tasks.project_id
                                 LEFT JOIN users ON users.id = tasks.assignee_id';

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
            $filters[] = 'tasks.assignee_id = :assignee_id';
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

    public function create(
        string $title, string $status, ?int $projectId, ?string $dueDate, ?int $stage = null, ?int $assigneeId = null,
    ): void {
        $statement = $this->database->prepare(
            'INSERT INTO tasks (title, status, project_id, due_date, stage, assignee_id)
             VALUES (:title, :status, :project_id, :due_date, :stage, :assignee_id)',
        );
        $statement->execute([
            'title' => $title,
            'status' => $status,
            'project_id' => $projectId,
            'due_date' => $dueDate,
            'stage' => $projectId === null ? null : ($stage ?? 1),
            'assignee_id' => $assigneeId,
        ]);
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

    public function update(
        int $id, string $title, string $status, ?int $projectId, ?string $dueDate, ?int $stage = null, ?int $assigneeId = null,
    ): bool {
        $statement = $this->database->prepare(
            'UPDATE tasks SET title = :title, status = :status, project_id = :project_id, due_date = :due_date,
                 stage = :stage, assignee_id = :assignee_id
             WHERE id = :id',
        );
        $statement->execute([
            'id' => $id,
            'title' => $title,
            'status' => $status,
            'project_id' => $projectId,
            'due_date' => $dueDate,
            'stage' => $projectId === null ? null : ($stage ?? 1),
            'assignee_id' => $assigneeId,
        ]);
        return $statement->rowCount() === 1;
    }

    public function moveOnBoard(int $projectId, int $stage, int $taskId, string $status): bool
    {
        $statement = $this->database->prepare(
            'UPDATE tasks SET status = :status WHERE id = :id AND project_id = :project AND stage = :stage',
        );
        $statement->execute(['status' => $status, 'id' => $taskId, 'project' => $projectId, 'stage' => $stage]);
        return $statement->rowCount() === 1;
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
            $row['assignee_id'] === null ? null : (int) $row['assignee_id'],
            $row['assignee_email'],
        );
    }
}
