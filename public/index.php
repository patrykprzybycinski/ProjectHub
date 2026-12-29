<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/controllers/DefaultController.php';
require_once dirname(__DIR__) . '/src/controllers/AuthController.php';
require_once dirname(__DIR__) . '/src/controllers/ProjectController.php';
require_once dirname(__DIR__) . '/src/controllers/TaskController.php';
require_once dirname(__DIR__) . '/src/controllers/WorkspaceApiController.php';
require_once dirname(__DIR__) . '/src/controllers/DashboardController.php';
require_once dirname(__DIR__) . '/src/controllers/GanttController.php';
require_once dirname(__DIR__) . '/src/controllers/TimeEntryController.php';
require_once dirname(__DIR__) . '/Routing.php';
require_once dirname(__DIR__) . '/src/Database.php';
require_once dirname(__DIR__) . '/src/repositories/NotificationRepository.php';

session_start([
    'cookie_httponly' => true,
    'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'cookie_samesite' => 'Lax',
    'use_strict_mode' => true,
]);
$_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));

// Połączenie powstaje raz na żądanie, dopiero gdy potrzebne są dane z bazy.
$database = null;
$getDatabase = static function () use (&$database): PDO {
    return $database ??= (new Database())->connect();
};
$projectRepository = null;
$getProjectRepository = static function () use (&$projectRepository, $getDatabase): ProjectRepository {
    return $projectRepository ??= new ProjectRepository($getDatabase());
};
$taskRepository = null;
$getTaskRepository = static function () use (&$taskRepository, $getDatabase): TaskRepository {
    return $taskRepository ??= new TaskRepository($getDatabase());
};
$getTimeEntryRepository = static fn (): TimeEntryRepository => new TimeEntryRepository($getDatabase());
$getTaskDetails = static fn (): TaskDetailsPage => new TaskDetailsPage($getProjectRepository(), $getTimeEntryRepository());
$userRepository = null;
$getUserRepository = static function () use (&$userRepository, $getDatabase): UserRepository {
    return $userRepository ??= new UserRepository($getDatabase());
};
$getNotificationRepository = static fn (): NotificationRepository => new NotificationRepository($getDatabase());

$controllerFactory = static function (string $class) use ($getDatabase, $getProjectRepository, $getTaskRepository, $getTimeEntryRepository, $getUserRepository, $getNotificationRepository, $getTaskDetails): AppController {
    return match ($class) {
        AuthController::class => new AuthController($getUserRepository, $getNotificationRepository),
        ProjectController::class => new ProjectController($getProjectRepository(), $getTaskRepository()),
        TaskController::class => new TaskController($getTaskRepository(), $getProjectRepository(), $getTaskDetails()),
        GanttController::class => new GanttController($getProjectRepository(), $getTaskRepository()),
        DashboardController::class => new DashboardController(
            $getProjectRepository(),
            $getTaskRepository(),
            new AnnouncementRepository($getDatabase()),
        ),
        TimeEntryController::class => new TimeEntryController($getTimeEntryRepository(), $getTaskRepository(), $getTaskDetails()),
        WorkspaceApiController::class => new WorkspaceApiController($getProjectRepository, $getTaskRepository),
        default => new $class(),
    };
};

$authorize = static function (string $class) use ($getUserRepository): bool {
    $userId = $_SESSION['user_id'] ?? null;
    $stamp = $_SESSION['auth_stamp'] ?? null;
    $account = is_int($userId) && is_string($stamp)
        ? $getUserRepository()->sessionAccount($userId, $stamp)
        : null;
    unset($_SESSION['user_email'], $_SESSION['display_name']);
    if ($account !== null) {
        $_SESSION['user_display_label'] = $account['displayLabel'];
        $_SESSION['user_role'] = $account['role'];
        return true;
    }

    unset($_SESSION['user_id'], $_SESSION['auth_stamp'], $_SESSION['user_display_label'], $_SESSION['user_role']);
    if ($class === WorkspaceApiController::class || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        http_response_code(401);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['error' => 'Zaloguj się, aby skorzystać z API.'], JSON_UNESCAPED_UNICODE);
    } elseif (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        http_response_code(401);
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'Zaloguj się, aby wykonać tę operację.';
    } else {
        header('Location: /login', true, 303);
    }
    return false;
};

$routing = new Routing($controllerFactory, $authorize);

require dirname(__DIR__) . '/src/routes.php';
header('Cache-Control: no-store');

try {
    $routeFound = $routing->dispatch(
        $_SERVER['REQUEST_METHOD'],
        $_SERVER['REQUEST_URI'],
    );

    if (!$routeFound) {
        http_response_code(404);
        (new DefaultController())->notFound();
    }
} catch (Throwable $exception) {
    error_log((string) $exception);
    http_response_code(500);
    if (str_starts_with($_SERVER['REQUEST_URI'], '/api/') || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['error' => 'Nie udało się obsłużyć żądania. Spróbuj ponownie później.']);
    } else {
        (new DefaultController())->serverError();
    }
}
