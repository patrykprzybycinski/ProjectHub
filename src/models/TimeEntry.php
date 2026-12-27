<?php

declare(strict_types=1);

final readonly class TimeEntry
{
    public function __construct(
        public int $id,
        public string $workedOn,
        public int $minutes,
        public string $description,
        public ?string $taskTitle = null,
        public ?string $projectTitle = null,
        public ?string $stageName = null,
        public ?string $authorName = null,
    ) {
    }

    public static function formatDuration(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;
        if ($hours === 0) {
            return $rest . ' min';
        }
        return $hours . ' h' . ($rest === 0 ? '' : ' ' . $rest . ' min');
    }
}
