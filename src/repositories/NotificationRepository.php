<?php

declare(strict_types=1);

final class NotificationRepository
{
    public function __construct(private PDO $database)
    {
    }

    public function assignedTasks(int $userId): array
    {
        $statement = $this->database->prepare(
            "SELECT tasks.id, tasks.title, projects.title AS project_title
             FROM tasks LEFT JOIN projects ON projects.id = tasks.project_id
             JOIN task_assignees ON task_assignees.task_id = tasks.id
             WHERE task_assignees.user_id = :user_id AND tasks.status <> 'done'
             ORDER BY tasks.created_at DESC, tasks.id DESC LIMIT 5",
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll();
    }

    public function deadlines(int $userId, string $today, string $until): array
    {
        $statement = $this->database->prepare(
            "SELECT tasks.id, tasks.title, tasks.due_date, projects.title AS project_title
             FROM tasks LEFT JOIN projects ON projects.id = tasks.project_id
             JOIN task_assignees ON task_assignees.task_id = tasks.id
             WHERE task_assignees.user_id = :user_id AND tasks.status <> 'done'
               AND tasks.due_date BETWEEN :today AND :until
             ORDER BY tasks.due_date, tasks.id LIMIT 5",
        );
        $statement->execute(['user_id' => $userId, 'today' => $today, 'until' => $until]);
        return $statement->fetchAll();
    }

    public function announcements(): array
    {
        return $this->database->query(
            'SELECT id, title, created_at FROM announcements ORDER BY created_at DESC, id DESC LIMIT 5',
        )->fetchAll();
    }
}
