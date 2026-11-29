<?php

declare(strict_types=1);

final readonly class TimeEntry
{
    public function __construct(
        public int $id,
        public string $workedOn,
        public int $minutes,
        public string $description,
    ) {
    }

    public static function today(): DateTimeImmutable
    {
        return new DateTimeImmutable('today', new DateTimeZone('Europe/Warsaw'));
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
