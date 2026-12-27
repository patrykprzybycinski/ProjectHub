<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/TimeEntry.php';
require_once __DIR__ . '/UserRepository.php';

final class TimeEntryRepository
{
    public function __construct(private PDO $database)
    {
    }

    /** @return list<TimeEntry> */
    public function findAll(int $userId, ?int $projectId, ?DateTimeImmutable $month): array
    {
        $conditions = ['entry.user_id = :user_id'];
        $parameters = ['user_id' => $userId];
        if ($projectId !== null) {
            $conditions[] = 'task.project_id = :project';
            $parameters['project'] = $projectId;
        }
        if ($month !== null) {
            $conditions[] = 'entry.worked_on BETWEEN :month_start AND :month_end';
            $parameters['month_start'] = $month->format('Y-m-d');
            $parameters['month_end'] = $month->modify('last day of this month')->format('Y-m-d');
        }
        $statement = $this->database->prepare(
            'SELECT entry.id, entry.worked_on, entry.minutes, entry.description,
                    task.title AS task_title, project.title AS project_title, stage.name AS stage_name
             FROM time_entries entry
             LEFT JOIN tasks task ON task.id = entry.task_id
             LEFT JOIN projects project ON project.id = task.project_id
             LEFT JOIN project_stages stage ON stage.project_id = task.project_id AND stage.position = task.stage
             WHERE ' . implode(' AND ', $conditions) . ' ORDER BY entry.worked_on DESC, entry.id DESC',
        );
        $statement->execute($parameters);
        return array_map($this->mapRow(...), $statement->fetchAll());
    }

    public function projectOptions(int $userId): array
    {
        $statement = $this->database->prepare(
            'SELECT project.id, project.title FROM projects project
             WHERE EXISTS (SELECT 1 FROM time_entries entry JOIN tasks task ON task.id = entry.task_id
                           WHERE entry.user_id = :user_id AND task.project_id = project.id)
             ORDER BY lower(project.title), project.id',
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function find(int $userId, int $id): ?TimeEntry
    {
        $statement = $this->database->prepare(
            'SELECT id, worked_on, minutes, description FROM time_entries WHERE user_id = :user_id AND id = :id',
        );
        $statement->execute(['user_id' => $userId, 'id' => $id]);
        $row = $statement->fetch();
        return $row === false ? null : $this->mapRow($row);
    }

    public function findForTask(int $taskId): array
    {
        $statement = $this->database->prepare(
            'SELECT entry.id, entry.worked_on, entry.minutes, entry.description, ' . UserRepository::DISPLAY_LABEL_SQL . ' AS author_name
             FROM time_entries entry
             JOIN task_assignees ON task_assignees.task_id = entry.task_id AND task_assignees.user_id = entry.user_id
             JOIN users ON users.id = entry.user_id
             WHERE entry.task_id = :task ORDER BY entry.worked_on DESC, entry.id DESC',
        );
        $statement->execute(['task' => $taskId]);
        return array_map($this->mapRow(...), $statement->fetchAll());
    }

    /** @return array{today: int, week: int, month: int} */
    public function totals(int $userId, DateTimeImmutable $today, ?int $projectId = null): array
    {
        $projectFilter = $projectId === null ? '' : ' AND task.project_id = :project';
        $statement = $this->database->prepare(
            'WITH dates AS (
                 SELECT CAST(:today AS date) AS today, CAST(:week AS date) AS week, CAST(:month AS date) AS month
             )
             SELECT COALESCE(SUM(minutes) FILTER (WHERE worked_on = dates.today), 0) AS today,
                    COALESCE(SUM(minutes) FILTER (WHERE worked_on >= dates.week), 0) AS week,
                    COALESCE(SUM(minutes) FILTER (WHERE worked_on >= dates.month), 0) AS month
             FROM time_entries LEFT JOIN tasks task ON task.id = time_entries.task_id CROSS JOIN dates
             WHERE user_id = :user_id AND worked_on BETWEEN LEAST(dates.week, dates.month) AND dates.today' . $projectFilter,
        );
        $statement->execute([
            'user_id' => $userId,
            'today' => $today->format('Y-m-d'),
            'week' => $today->modify('monday this week')->format('Y-m-d'),
            'month' => $today->format('Y-m-01'),
        ] + ($projectId === null ? [] : ['project' => $projectId]));
        $totals = $statement->fetch();
        return ['today' => (int) $totals['today'], 'week' => (int) $totals['week'], 'month' => (int) $totals['month']];
    }

    public function update(int $userId, int $id, string $workedOn, int $minutes, string $description): bool
    {
        $statement = $this->database->prepare(
            'UPDATE time_entries SET worked_on = :worked_on, minutes = :minutes, description = :description
             WHERE user_id = :user_id AND id = :id',
        );
        $statement->execute([
            'user_id' => $userId,
            'id' => $id,
            'worked_on' => $workedOn,
            'minutes' => $minutes,
            'description' => $description,
        ]);
        return $statement->rowCount() === 1;
    }

    public function logTaskTime(
        int $userId, int $taskId, string $workedOn, int $minutes, string $description,
    ): bool {
        $statement = $this->database->prepare(
            'INSERT INTO time_entries (user_id, task_id, worked_on, minutes, description)
             SELECT task_assignees.user_id, tasks.id, CAST(:worked_on AS date), :minutes, :description
             FROM tasks JOIN task_assignees ON task_assignees.task_id = tasks.id
             WHERE tasks.id = :task AND tasks.stage IS NOT NULL AND task_assignees.user_id = :user_id
             FOR SHARE OF tasks, task_assignees',
        );
        $statement->execute([
            'user_id' => $userId,
            'task' => $taskId,
            'worked_on' => $workedOn,
            'minutes' => $minutes,
            'description' => $description,
        ]);
        return $statement->rowCount() === 1;
    }

    public function delete(int $userId, int $id): bool
    {
        $statement = $this->database->prepare('DELETE FROM time_entries WHERE user_id = :user_id AND id = :id');
        $statement->execute(['user_id' => $userId, 'id' => $id]);
        return $statement->rowCount() === 1;
    }

    private function mapRow(array $row): TimeEntry
    {
        return new TimeEntry(
            (int) $row['id'], $row['worked_on'], (int) $row['minutes'], $row['description'],
            $row['task_title'] ?? null, $row['project_title'] ?? null, $row['stage_name'] ?? null,
            $row['author_name'] ?? null,
        );
    }
}
