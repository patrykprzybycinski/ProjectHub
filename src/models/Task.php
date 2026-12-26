<?php

declare(strict_types=1);

final readonly class Task
{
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
        public ?int $assigneeId = null,
        public ?string $assigneeEmail = null,
    ) {
    }

    public function getStatusLabel(): string
    {
        return self::STATUSES[$this->status];
    }
}
