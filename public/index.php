<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/controllers/DefaultController.php';
require_once dirname(__DIR__) . '/src/controllers/AuthController.php';
require_once dirname(__DIR__) . '/src/controllers/ProjectController.php';
require_once dirname(__DIR__) . '/src/controllers/TaskController.php';
require_once dirname(__DIR__) . '/src/controllers/WorkspaceApiController.php';
require_once dirname(__DIR__) . '/src/controllers/DashboardController.php';
require_once dirname(__DIR__) . '/src/controllers/TimeEntryController.php';
require_once dirname(__DIR__) . '/Routing.php';
require_once dirname(__DIR__) . '/src/Database.php';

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
$userRepository = null;
$getUserRepository = static function () use (&$userRepository, $getDatabase): UserRepository {
    return $userRepository ??= new UserRepository($getDatabase());
};

$controllerFactory = static function (string $class) use ($getDatabase, $getProjectRepository, $getTaskRepository, $getTimeEntryRepository, $getUserRepository): AppController {
    return match ($class) {
        AuthController::class => new AuthController($getUserRepository),
        ProjectController::class => new ProjectController($getProjectRepository(), $getTaskRepository()),
        TaskController::class => new TaskController($getTaskRepository(), $getProjectRepository()),
        DashboardController::class => new DashboardController(
            $getProjectRepository(),
            $getTaskRepository(),
            new AnnouncementRepository($getDatabase()),
        ),
        TimeEntryController::class => new TimeEntryController($getTimeEntryRepository()),
        WorkspaceApiController::class => new WorkspaceApiController($getProjectRepository, $getTaskRepository),
        default => new $class(),
    };
};

$authorize = static function (string $class, string $action) use ($getUserRepository): bool {
    header('Cache-Control: no-store');
    if ($class === DefaultController::class
        || ($class === AuthController::class && !in_array($action, ['showSettings', 'changePassword'], true))) {
        return true;
    }

    $userId = $_SESSION['user_id'] ?? null;
    $stamp = $_SESSION['auth_stamp'] ?? null;
    if (is_int($userId) && is_string($stamp) && $getUserRepository()->matchesSession($userId, $stamp)) {
        return true;
    }

    unset($_SESSION['user_id'], $_SESSION['auth_stamp']);
    if ($class === WorkspaceApiController::class) {
        http_response_code(401);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['error' => 'Zaloguj się, aby skorzystać z API.'], JSON_UNESCAPED_UNICODE);
    } else {
        header('Location: /login', true, 303);
    }
    return false;
};

$routing = new Routing($controllerFactory, $authorize);

// TU BĘDZIEMY DEFINIOWAĆ WSZYSTKIE TRASY WYSTĘPUJĄCE W NASZYM PROJEKCIE
$routing->get('/projects', ProjectController::class, 'index');
$routing->get('/projects/new', ProjectController::class, 'create');
$routing->post('/projects', ProjectController::class, 'store');
$routing->get('/projects/{id}', ProjectController::class, 'show');
$routing->get('/projects/{id}/stages/{stage}', ProjectController::class, 'board');
$routing->post('/projects/{id}/stages/{stage}/tasks/{taskId}/move', ProjectController::class, 'moveTask');
$routing->get('/projects/{id}/edit', ProjectController::class, 'edit');
$routing->post('/projects/{id}/update', ProjectController::class, 'update');
$routing->post('/projects/{id}/delete', ProjectController::class, 'delete');
$routing->get('/', DefaultController::class, 'index');
$routing->get('/login', AuthController::class, 'showLogin');
$routing->post('/login', AuthController::class, 'login');
$routing->get('/register', AuthController::class, 'showRegister');
$routing->post('/register', AuthController::class, 'register');
$routing->post('/logout', AuthController::class, 'logout');
$routing->get('/settings', AuthController::class, 'showSettings');
$routing->post('/settings/password', AuthController::class, 'changePassword');
$routing->get('/forgot-password', AuthController::class, 'showForgotPassword');
$routing->post('/forgot-password', AuthController::class, 'sendResetLink');
$routing->get('/reset-password', AuthController::class, 'showResetPassword');
$routing->post('/reset-password', AuthController::class, 'resetPassword');
$routing->get('/dashboard', DashboardController::class, 'index');
$routing->post('/dashboard/announcements', DashboardController::class, 'publishAnnouncement');
$routing->get('/tasks', TaskController::class, 'index');
$routing->get('/tasks/new', TaskController::class, 'create');
$routing->post('/tasks', TaskController::class, 'store');
$routing->get('/tasks/{id}/edit', TaskController::class, 'edit');
$routing->post('/tasks/{id}/update', TaskController::class, 'update');
$routing->get('/time', TimeEntryController::class, 'index');
$routing->get('/time/new', TimeEntryController::class, 'create');
$routing->post('/time', TimeEntryController::class, 'store');
$routing->get('/time/{id}/edit', TimeEntryController::class, 'edit');
$routing->post('/time/{id}/update', TimeEntryController::class, 'update');
$routing->get('/time/{id}/delete', TimeEntryController::class, 'confirmDelete');
$routing->post('/time/{id}/delete', TimeEntryController::class, 'delete');

$routing->get('/api/projects', WorkspaceApiController::class, 'projects');
$routing->post('/api/projects/search', WorkspaceApiController::class, 'searchProjects');
$routing->get('/api/tasks', WorkspaceApiController::class, 'tasks');
$routing->post('/api/tasks/search', WorkspaceApiController::class, 'searchTasks');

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
    if (str_starts_with($_SERVER['REQUEST_URI'], '/api/')) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['error' => 'Nie udało się obsłużyć żądania. Spróbuj ponownie później.']);
    } else {
        (new DefaultController())->serverError();
    }
}
