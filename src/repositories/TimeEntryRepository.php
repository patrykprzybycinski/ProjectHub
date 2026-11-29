<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/TimeEntry.php';

final class TimeEntryRepository
{
    public function __construct(private PDO $database)
    {
    }

    /** @return list<TimeEntry> */
    public function findAll(int $userId): array
    {
        $statement = $this->database->prepare(
            'SELECT id, worked_on, minutes, description FROM time_entries
             WHERE user_id = :user_id ORDER BY worked_on DESC, id DESC',
        );
        $statement->execute(['user_id' => $userId]);
        return array_map($this->mapRow(...), $statement->fetchAll());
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

    /** @return array{today: int, week: int, month: int} */
    public function totals(int $userId, DateTimeImmutable $today): array
    {
        $statement = $this->database->prepare(
            'WITH dates AS (
                 SELECT CAST(:today AS date) AS today, CAST(:week AS date) AS week, CAST(:month AS date) AS month
             )
             SELECT COALESCE(SUM(minutes) FILTER (WHERE worked_on = dates.today), 0) AS today,
                    COALESCE(SUM(minutes) FILTER (WHERE worked_on >= dates.week), 0) AS week,
                    COALESCE(SUM(minutes) FILTER (WHERE worked_on >= dates.month), 0) AS month
             FROM time_entries CROSS JOIN dates
             WHERE user_id = :user_id AND worked_on BETWEEN LEAST(dates.week, dates.month) AND dates.today',
        );
        $statement->execute([
            'user_id' => $userId,
            'today' => $today->format('Y-m-d'),
            'week' => $today->modify('monday this week')->format('Y-m-d'),
            'month' => $today->format('Y-m-01'),
        ]);
        $totals = $statement->fetch();
        return ['today' => (int) $totals['today'], 'week' => (int) $totals['week'], 'month' => (int) $totals['month']];
    }

    public function create(int $userId, string $workedOn, int $minutes, string $description): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO time_entries (user_id, worked_on, minutes, description)
             VALUES (:user_id, :worked_on, :minutes, :description)',
        );
        $statement->execute(['user_id' => $userId, 'worked_on' => $workedOn, 'minutes' => $minutes, 'description' => $description]);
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

    public function delete(int $userId, int $id): bool
    {
        $statement = $this->database->prepare('DELETE FROM time_entries WHERE user_id = :user_id AND id = :id');
        $statement->execute(['user_id' => $userId, 'id' => $id]);
        return $statement->rowCount() === 1;
    }

    private function mapRow(array $row): TimeEntry
    {
        return new TimeEntry((int) $row['id'], $row['worked_on'], (int) $row['minutes'], $row['description']);
    }
}
