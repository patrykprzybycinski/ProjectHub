<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/models/TimeEntry.php';
require_once dirname(__DIR__) . '/repositories/AnnouncementRepository.php';

final class DashboardController extends AppController
{
    public function __construct(
        private ProjectRepository $projects,
        private TaskRepository $tasks,
        private AnnouncementRepository $announcements,
    ) {
    }

    public function index(): void
    {
        $this->dashboard();
    }

    public function publishAnnouncement(): void
    {
        $token = $_POST['csrf_token'] ?? null;
        if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
            http_response_code(403);
            $this->dashboard(error: 'Formularz wygasł. Spróbuj ponownie.');
            return;
        }

        $title = $_POST['title'] ?? null;
        $message = $_POST['message'] ?? null;
        $title = is_string($title) ? trim($title) : '';
        $message = is_string($message) ? trim($message) : '';

        $error = match (true) {
            !$this->validAnnouncementText($title, 120) => 'Tytuł musi mieć od 1 do 120 znaków.',
            !$this->validAnnouncementText($message, 2000) => 'Treść musi mieć od 1 do 2000 znaków.',
            default => null,
        };
        if ($error !== null) {
            http_response_code(422);
            $this->dashboard($title, $message, $error);
            return;
        }

        $this->announcements->publish($_SESSION['user_id'], $title, $message);
        header('Location: /dashboard#announcements', true, 303);
    }

    private function dashboard(string $title = '', string $message = '', ?string $error = null): void
    {
        $today = TimeEntry::today();
        $date = $today->format('Y-m-d');
        $this->render('dashboard', [
            'pageTitle' => 'Panel główny',
            'workspaceSection' => '/dashboard',
            'today' => $today,
            'activeProjects' => $this->projects->findActive(),
            'upcomingTasks' => $this->tasks->findUpcoming($date),
            'todayTasks' => $this->tasks->findDueOn($date),
            'announcements' => $this->announcements->findRecent(),
            'announcementTitle' => $title,
            'announcementMessage' => $message,
            'announcementError' => $error,
        ]);
    }

    private function validAnnouncementText(string $text, int $maxLength): bool
    {
        $length = preg_match_all('/./us', $text);
        return $length !== false && $length > 0 && $length <= $maxLength && !str_contains($text, "\0");
    }
}
