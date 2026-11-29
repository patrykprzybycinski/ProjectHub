<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';


final class DashboardController extends AppController
{
    public function __construct(
        private Closure $getProjectRepository,
        private Closure $getTaskRepository,
        private Closure $getTimeEntryRepository,
    ) {
    }

    public function index(): void
    {
        $tasks = ($this->getTaskRepository)();
        $this->render('dashboard', [
            'pageTitle' => 'Panel główny',
            'workspaceSection' => '/dashboard',
            'activeProjects' => ($this->getProjectRepository)()->countActive(),
            'activeTasks' => $tasks->countActive(),
            'upcomingTasks' => $tasks->findUpcoming(),
            'weeklyMinutes' => ($this->getTimeEntryRepository)()->totals($_SESSION['user_id'], TimeEntry::today())['week'],
        ]);
    }

    public function notFound(): void
    {
        $this->render('not-found', [
            'pageTitle' => 'Nie znaleziono strony',
        ]);
    }
}
