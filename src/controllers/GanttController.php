<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/GanttSchedule.php';
require_once dirname(__DIR__) . '/GanttTimeline.php';
require_once dirname(__DIR__) . '/repositories/ProjectRepository.php';
require_once dirname(__DIR__) . '/repositories/TaskRepository.php';

final class GanttController extends AppController
{
    public function __construct(private ProjectRepository $projects, private TaskRepository $tasks)
    {
    }

    public function index(): void
    {
        $today = $this->today();
        $projects = [];
        $active = null;
        foreach ($this->projects->findAll() as $project) {
            $projects[$project->getId()] = $project;
            if ($project->getStatus() === 'active') {
                $active ??= $project;
            }
        }
        $requestedProject = $_GET['project'] ?? null;
        $selected = is_string($requestedProject) ? ($projects[$requestedProject] ?? null) : null;
        $selected ??= $active ?? ($projects[array_key_first($projects)] ?? null);
        $scale = $_GET['scale'] ?? '';
        $scale = is_string($scale) && isset(GanttTimeline::SCALES[$scale]) ? $scale : 'week';
        $status = $_GET['status'] ?? '';
        $status = is_string($status) && isset(Task::STATUSES[$status]) ? $status : '';

        $schedule = $selected === null ? null : (new GanttSchedule($today->getTimezone()))->data(
            $selected,
            $this->projects->stages($selected->getId()),
            $this->tasks->findAll(projectId: $selected->getId()),
            $status,
        );
        $currentAnchor = match ($scale) {
            'day', 'week' => $today->modify('-1 week'),
            'month' => $today->modify('first day of last month'),
        };
        $date = $_GET['date'] ?? '';
        if (is_string($date) && $this->isValidDate($date)) {
            $anchor = new DateTimeImmutable($date, $today->getTimezone());
        } else {
            $anchor = $currentAnchor;
            $projectStart = $schedule['projectRow']['start'] ?? null;
            $projectDue = $schedule['projectRow']['due'] ?? null;
            $currentWindow = new GanttTimeline($scale, $anchor);
            if ($projectStart !== null && $projectStart >= $currentWindow->end) {
                $anchor = $projectStart;
            } elseif ($projectDue !== null && $projectDue < $currentWindow->start) {
                $anchor = $projectStart ?? $projectDue;
            }
        }

        $this->render('gantt', [
            'pageTitle' => 'Gantt',
            'workspaceSection' => '/gantt',
            'projects' => $projects,
            'project' => $selected,
            'schedule' => $schedule,
            'status' => $status,
            'timeline' => new GanttTimeline($scale, $anchor),
            'currentAnchor' => $currentAnchor,
            'anchor' => $anchor,
            'today' => $today,
        ]);
    }
}
