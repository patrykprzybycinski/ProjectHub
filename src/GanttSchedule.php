<?php

declare(strict_types=1);

require_once __DIR__ . '/models/Project.php';
require_once __DIR__ . '/models/Task.php';

final readonly class GanttSchedule
{
    public function __construct(private DateTimeZone $timezone)
    {
    }

    public function data(Project $project, array $stages, array $tasks, string $status): array
    {
        $projectUrl = '/projects/' . $project->getId();
        $byStage = [];
        $done = 0;
        $undated = 0;
        $earliest = null;
        $latest = null;
        foreach ($tasks as $task) {
            $start = $this->date($task->startDate?->format('Y-m-d'));
            $due = $this->date($task->dueDate?->format('Y-m-d'));
            $firstDay = $start ?? $due;
            $lastDay = $due ?? $start;
            if ($firstDay !== null && ($earliest === null || $firstDay < $earliest)) {
                $earliest = $firstDay;
            }
            if ($lastDay !== null && ($latest === null || $lastDay > $latest)) {
                $latest = $lastDay;
            }
            $undated += (int) ($start === null && $due === null);
            $done += (int) ($task->status === 'done');
            $byStage[$task->stage ?? 0][] = [
                'title' => $task->title, 'url' => '/tasks/' . $task->id, 'start' => $start, 'due' => $due,
                'state' => $task->status, 'meta' => $task->getStatusLabel(),
                'assignees' => $task->assigneeLabel(),
            ];
        }
        if (isset($byStage[0])) {
            $stages[0] = ['name' => 'Bez etapu', 'dueDate' => null];
        }
        $groups = [];
        foreach ($stages as $position => $stage) {
            $rows = $byStage[$position] ?? [];
            $stageDone = count(array_filter($rows, static fn (array $row): bool => $row['state'] === 'done'));
            $due = $this->date($stage['dueDate']);
            if ($due !== null && ($latest === null || $due > $latest)) {
                $latest = $due;
            }
            $visibleRows = $status === '' ? $rows : array_filter($rows, static fn (array $row): bool => $row['state'] === $status);
            if ($status !== '' && $visibleRows === []) {
                continue;
            }
            $groups[$position] = [
                'title' => $stage['name'],
                'url' => $position === 0 ? $projectUrl : $projectUrl . '/stages/' . $position,
                'start' => null, 'due' => $due, 'state' => $rows !== [] && $stageDone === count($rows) ? 'done' : 'stage',
                'meta' => $stageDone . ' / ' . count($rows) . ' ukończonych',
                'rows' => $visibleRows,
            ];
        }

        $start = $this->date($project->startDate);
        $due = $this->date($project->dueDate);
        $effectiveStart = $start ?? $earliest;
        $effectiveDue = $due ?? $latest;
        if ($effectiveStart !== null && $effectiveDue !== null && $effectiveStart > $effectiveDue) {
            $effectiveStart = $start;
            $effectiveDue = $due;
        }

        return [
            'projectRow' => [
                'title' => $project->getTitle(), 'url' => $projectUrl, 'state' => $project->getState(),
                'start' => $effectiveStart, 'due' => $effectiveDue,
                'meta' => $start !== $effectiveStart || $due !== $effectiveDue
                    ? $project->getStatusLabel() . ' · Daty z harmonogramu'
                    : $project->getStatusLabel(),
                'progress' => Project::taskProgress($done, count($tasks)),
            ],
            'groups' => $groups,
            'totals' => ['tasks' => count($tasks), 'done' => $done, 'undated' => $undated],
        ];
    }

    private function date(?string $date): ?DateTimeImmutable
    {
        return $date === null ? null : new DateTimeImmutable($date, $this->timezone);
    }
}
