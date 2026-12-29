<?php

declare(strict_types=1);

final class GanttTimeline
{
    public const SCALES = ['day' => 'Dni', 'week' => 'Tygodnie', 'month' => 'Miesiące'];

    private const LENGTHS = ['day' => 28, 'week' => 12, 'month' => 12];
    private const MONTHS = [
        1 => 'Styczeń', 'Luty', 'Marzec', 'Kwiecień', 'Maj', 'Czerwiec',
        'Lipiec', 'Sierpień', 'Wrzesień', 'Październik', 'Listopad', 'Grudzień',
    ];
    private const WEEKDAYS = [1 => 'Pn', 'Wt', 'Śr', 'Cz', 'Pt', 'So', 'Nd'];

    public readonly DateTimeImmutable $start;
    public readonly DateTimeImmutable $end;
    public readonly int $columns;
    private array $ticks = [];

    public function __construct(public readonly string $scale, DateTimeImmutable $anchor)
    {
        $this->columns = self::LENGTHS[$scale];
        $this->start = match ($scale) {
            'day', 'week' => $anchor->modify('monday this week'),
            'month' => $anchor->modify('first day of this month'),
        };
        $this->end = $this->shift($this->start, $this->columns);
        $date = $this->start;
        for ($i = 0; $i < $this->columns; $i++) {
            $next = $this->shift($date, 1);
            $this->ticks[] = ['start' => $date, 'end' => $next];
            $date = $next;
        }
    }

    public function adjacent(int $direction): DateTimeImmutable
    {
        return $this->shift($this->start, $direction * $this->columns);
    }

    public function ticks(DateTimeImmutable $today): array
    {
        return array_map(function (array $tick) use ($today): array {
            $date = $tick['start'];
            return [
                'label' => match ($this->scale) {
                    'day' => $date->format('j'),
                    'week' => $date->format('d.m') . '–' . $tick['end']->modify('-1 day')->format('d.m'),
                    'month' => self::MONTHS[(int) $date->format('n')],
                },
                'weekday' => $this->scale === 'day' ? self::WEEKDAYS[(int) $date->format('N')] : null,
                'weekend' => $this->scale === 'day' && (int) $date->format('N') >= 6,
                'current' => $today >= $date && $today < $tick['end'],
            ];
        }, $this->ticks);
    }

    public function headings(): array
    {
        $groups = [];
        foreach ($this->ticks as $tick) {
            $date = $tick['start'];
            $label = $this->scale === 'month'
                ? $date->format('Y')
                : self::MONTHS[(int) $date->format('n')] . ' ' . $date->format('Y');
            $groups[$label] = ($groups[$label] ?? 0) + 1;
        }
        return $groups;
    }

    public function position(DateTimeImmutable $date, bool $center = false): ?float
    {
        if ($date < $this->start || $date >= $this->end) {
            return null;
        }
        foreach ($this->ticks as $index => $tick) {
            if ($date < $tick['end']) {
                $offset = $tick['start']->diff($date)->days + ($center ? 0.5 : 0);
                $length = $tick['start']->diff($tick['end'])->days;
                return 100 * ($index + $offset / $length) / $this->columns;
            }
        }
        return null;
    }

    public function plot(?DateTimeImmutable $start, ?DateTimeImmutable $due): ?array
    {
        if ($start === null && $due === null) {
            return null;
        }
        if ($start === null || $due === null) {
            $position = $this->position($start ?? $due, center: true);
            return $position === null ? null : [
                'left' => $position, 'width' => 0, 'shape' => $start === null ? 'due' : 'start',
            ];
        }
        $end = $due->modify('+1 day');
        if ($start > $due || $end <= $this->start || $start >= $this->end) {
            return null;
        }
        $left = $this->position(max($start, $this->start));
        $right = $end >= $this->end ? 100 : $this->position($end);
        return [
            'left' => $left, 'width' => $right - $left, 'shape' => 'bar',
            'continuesBefore' => $start < $this->start, 'continuesAfter' => $end > $this->end,
        ];
    }

    private function shift(DateTimeImmutable $date, int $count): DateTimeImmutable
    {
        return $date->modify(sprintf('%+d %ss', $count, $this->scale));
    }
}
