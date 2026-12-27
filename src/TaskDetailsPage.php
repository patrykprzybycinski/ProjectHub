<?php

declare(strict_types=1);

require_once __DIR__ . '/repositories/ProjectRepository.php';
require_once __DIR__ . '/repositories/TimeEntryRepository.php';
require_once __DIR__ . '/models/Task.php';

final class TaskDetailsPage
{
    public function __construct(private ProjectRepository $projects, private TimeEntryRepository $entries)
    {
    }

    public function data(Task $task, int $userId, DateTimeImmutable $day, array $timeValues = []): array
    {
        $today = $day->format('Y-m-d');
        $stageName = $task->projectId === null ? null : ($this->projects->stages($task->projectId)[$task->stage]['name'] ?? null);
        return [
            'pageTitle' => $task->title,
            'workspaceSection' => $stageName === null ? '/tasks' : '/projects',
            'returnUrl' => $stageName === null ? '/tasks' : '/projects/' . $task->projectId . '/stages/' . $task->stage,
            'action' => '/tasks/' . $task->id . '/time',
            'task' => $task,
            'stageName' => $stageName,
            'canLogTime' => $task->canLogTime($userId),
            'history' => $this->entries->findForTask($task->id),
            'today' => $today,
            'values' => $timeValues + ['worked_on' => $today, 'hours' => '0', 'minutes' => '0', 'description' => ''],
        ];
    }
}
