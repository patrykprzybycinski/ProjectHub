<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/Task.php';

final class TaskRepository
{
    private const SELECT_TASKS = 'SELECT tasks.id, tasks.project_id, tasks.title, tasks.status, tasks.due_date,
                                        projects.title AS project_title
                                 FROM tasks
                                 LEFT JOIN projects ON projects.id = tasks.project_id';

    public function __construct(private PDO $database)
    {
    }

    /** @return list<Task> */
    public function findAll(?int $projectId = null): array
    {
        $sql = self::SELECT_TASKS;
        $parameters = [];
        if ($projectId !== null) {
            $sql .= ' WHERE tasks.project_id = :project_id';
            $parameters['project_id'] = $projectId;
        }
        $sql .= " ORDER BY (tasks.status = 'done'), tasks.due_date NULLS LAST, tasks.id DESC";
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

    public function create(string $title, string $status, ?int $projectId, ?string $dueDate): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO tasks (title, status, project_id, due_date)
             VALUES (:title, :status, :project_id, :due_date)',
        );
        $statement->execute([
            'title' => $title,
            'status' => $status,
            'project_id' => $projectId,
            'due_date' => $dueDate,
        ]);
    }

    public function countActive(): int
    {
        return (int) $this->database->query("SELECT count(*) FROM tasks WHERE status = 'active'")->fetchColumn();
    }

    public function update(int $id, string $title, string $status, ?int $projectId, ?string $dueDate): bool
    {
        $statement = $this->database->prepare(
            'UPDATE tasks SET title = :title, status = :status, project_id = :project_id, due_date = :due_date
             WHERE id = :id',
        );
        $statement->execute([
            'id' => $id,
            'title' => $title,
            'status' => $status,
            'project_id' => $projectId,
            'due_date' => $dueDate,
        ]);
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
        );
    }
}
