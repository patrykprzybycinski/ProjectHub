<?php

declare(strict_types=1);

final readonly class Task
{
    public const PRIORITIES = ['low' => 'Niski', 'normal' => 'Normalny', 'high' => 'Wysoki'];

    public const STATUSES = [
        'pending' => 'Do zrobienia',
        'active' => 'W toku',
        'review' => 'Do weryfikacji',
        'blocked' => 'Zablokowane',
        'done' => 'Zakończone',
    ];

    public function __construct(
        public int $id,
        public ?int $projectId,
        public ?string $projectTitle,
        public string $title,
        public string $status,
        public ?DateTimeImmutable $dueDate,
        public ?int $stage = null,
        public array $assignees = [],
        public ?string $description = null,
        public ?DateTimeImmutable $startDate = null,
        public ?string $estimateHours = null,
        public string $priority = 'normal',
        public int $loggedMinutes = 0,
    ) {
    }

    public function getStatusLabel(): string
    {
        return self::STATUSES[$this->status];
    }

    public function assigneeLabel(): string
    {
        return $this->assignees === [] ? 'Bez przypisania' : implode(', ', $this->assignees);
    }

    public function estimatedMinutes(): ?int
    {
        return $this->estimateHours === null ? null : max(1, (int) round((float) $this->estimateHours * 60));
    }

    public function canLogTime(int $userId): bool
    {
        return $this->stage !== null && isset($this->assignees[$userId]);
    }
}
