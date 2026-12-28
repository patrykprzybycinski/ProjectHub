<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/repositories/AnnouncementRepository.php';

final class DashboardController extends AppController
{
    private const FONTS = ['system' => 'Domyślna', 'serif' => 'Szeryfowa', 'mono' => 'Maszynowa'];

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

    public function newAnnouncement(): void
    {
        $this->dashboard(editorOpen: true);
    }

    public function myWork(): void
    {
        $today = $this->today();
        $myWork = $this->tasks->assignedWorkSummary($_SESSION['user_id'], $today->format('Y-m-d'));
        ob_start();
        try {
            require dirname(__DIR__, 2) . '/public/views/partials/dashboard-my-work.html.php';
            $content = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $this->respondJson(['content' => $content, 'open' => $myWork['open'], 'dueToday' => $myWork['dueToday']]);
    }

    public function publishAnnouncement(): void
    {
        if (!$this->requireCsrf(fn (string $message) => $this->dashboard(editorOpen: true, error: $message))) {
            return;
        }

        $title = $_POST['title'] ?? null;
        $message = $_POST['message'] ?? null;
        $title = is_string($title) ? trim($title) : '';
        $message = is_string($message) ? str_replace(["\r\n", "\r"], "\n", $message) : '';
        $font = $_POST['font'] ?? 'system';
        $font = is_string($font) && isset(self::FONTS[$font]) ? $font : 'system';
        $formatting = $this->readFormatting($_POST['formatting'] ?? '', $message);

        $error = match (true) {
            !$this->validAnnouncementText($title, 120) => 'Tytuł musi mieć od 1 do 120 znaków.',
            !$this->validAnnouncementText($message, 2000) => 'Treść musi mieć od 1 do 2000 znaków.',
            default => null,
        };
        if ($error !== null) {
            http_response_code(422);
            $this->dashboard(editorOpen: true, title: $title, message: $message, font: $font, formatting: $formatting, error: $error);
            return;
        }

        $this->announcements->publish($_SESSION['user_id'], $title, $message, $font, $formatting);
        $this->redirectWithSuccess('/dashboard#announcements', 'Dodano ogłoszenie.');
    }

    private function dashboard(
        bool $editorOpen = false, string $title = '', string $message = '', string $font = 'system', array $formatting = [], ?string $error = null,
    ): void
    {
        $today = $this->today();
        $date = $today->format('Y-m-d');
        $this->render('dashboard', [
            'pageTitle' => 'Panel główny',
            'workspaceSection' => '/dashboard',
            'today' => $today,
            'activeProjects' => $this->projects->findActive(),
            'upcomingTasks' => $this->tasks->findUpcoming($date),
            'todayTasks' => $this->tasks->findDueOn($date),
            'myWork' => $this->tasks->assignedWorkSummary($_SESSION['user_id'], $date),
            'announcements' => $this->announcements->findRecent(),
            'announcementTitle' => $title,
            'announcementMessage' => $message,
            'announcementError' => $error,
            'announcementEditorOpen' => $editorOpen,
            'announcementFont' => $font,
            'announcementFonts' => self::FONTS,
            'announcementFormatting' => $formatting,
        ]);
    }

    private function readFormatting(mixed $raw, string $message): array
    {
        if (!is_string($raw) || $raw === '' || strlen($raw) > 160000) {
            return [];
        }
        $runs = json_decode($raw, true, 8);
        if (!is_array($runs) || !array_is_list($runs) || count($runs) > 2000) {
            return [];
        }
        $formatting = [];
        foreach ($runs as $run) {
            if (!is_array($run) || !is_string($run['text'] ?? null)) {
                return [];
            }
            $formatting[] = ['text' => $run['text'], 'bold' => ($run['bold'] ?? null) === true, 'italic' => ($run['italic'] ?? null) === true];
        }
        return implode('', array_column($formatting, 'text')) === $message ? $formatting : [];
    }

    private function validAnnouncementText(string $text, int $maxLength): bool
    {
        $length = preg_match_all('/./us', $text);
        return $length !== false && trim($text) !== '' && $length <= $maxLength && !str_contains($text, "\0");
    }
}
