<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/controllers/AppController.php';
require_once dirname(__DIR__) . '/src/models/Project.php';
require_once dirname(__DIR__) . '/src/models/Task.php';

final class ValidationProbe extends AppController
{
    public function dateIsValid(string $date): bool
    {
        return $this->isValidDate($date);
    }

    public function acceptCsrf(Closure $onFailure): bool
    {
        return $this->requireCsrf($onFailure);
    }
}

$admin = new WorkspaceAccess(1, WorkspaceAccess::ADMIN);
$manager = new WorkspaceAccess(2, WorkspaceAccess::USER);
$member = new WorkspaceAccess(3, WorkspaceAccess::USER);
$unknownRole = new WorkspaceAccess(2, 'UNKNOWN');
$task = new Task(1, 1, 'Projekt testowy', 'Zadanie testowe', 'active', null, 2, [3 => 'Członek zespołu']);
$validation = new ValidationProbe();
$tests = [
    'administrator zarządza cudzym projektem' => $admin->canManageProject(2),
    'administrator zarządza projektem bez kierownika' => $admin->canManageProject(null),
    'kierownik zarządza własnym projektem' => $manager->canManageProject(2),
    'użytkownik nie zarządza cudzym projektem' => !$member->canManageProject(2),
    'użytkownik nie zarządza projektem bez kierownika' => !$manager->canManageProject(null),
    'nieznana rola nie nadaje uprawnień kierownika' => !$unknownRole->canManageProject(2),
    'zwykły użytkownik zostaje kierownikiem własnego nowego projektu' => $manager->managerForNewProject(3) === 2,
    'administrator może wybrać kierownika' => $admin->managerForNewProject(2) === 2,
    'administrator może utworzyć projekt bez kierownika' => $admin->managerForNewProject(null) === null,
    'przypisany członek zespołu może przenieść zadanie' => $member->canMoveTask(2, $task->assignees),
    'kierownik może przenieść nieprzypisane zadanie' => $manager->canMoveTask(2, []),
    'obcy użytkownik nie może przenieść nieprzypisanego zadania' => !$member->canMoveTask(2, []),
    'przypisany użytkownik może zalogować czas' => $task->canLogTime(3),
    'administrator bez przypisania nie loguje czasu za zespół' => !$task->canLogTime(1),
    'data przestępna przechodzi walidację' => $validation->dateIsValid('2028-02-29'),
    'nieistniejąca data jest odrzucana' => !$validation->dateIsValid('2027-02-29'),
    'data w niewłaściwym formacie jest odrzucana' => !$validation->dateIsValid('29.02.2028'),
    'poprawny model projektu zachowuje tytuł' => (new Project(null, 'Projekt testowy', null, 'planned'))->getTitle() === 'Projekt testowy',
];

foreach ([['', 'planned'], ['Projekt testowy', 'invalid']] as $index => [$title, $status]) {
    $rejected = false;
    try {
        new Project(null, $title, null, $status);
    } catch (InvalidArgumentException) {
        $rejected = true;
    }
    $tests['nieprawidłowy projekt, wariant ' . ($index + 1)] = $rejected;
}

$_SESSION = ['csrf_token' => 'expected'];
$_POST = ['csrf_token' => 'expected'];
$csrfError = null;
$rememberError = static function (string $message) use (&$csrfError): void {
    $csrfError = $message;
};
$tests['poprawny CSRF przechodzi i nie uruchamia obsługi błędu'] = $validation->acceptCsrf($rememberError) && $csrfError === null;
foreach ([[], ['csrf_token' => 'wrong'], ['csrf_token' => ['expected']]] as $index => $post) {
    $_POST = $post;
    $csrfError = null;
    $tests['nieprawidłowy CSRF, wariant ' . ($index + 1)] =
        !$validation->acceptCsrf($rememberError) && http_response_code() === 403 && $csrfError !== null;
}

$errors = 0;
foreach ($tests as $name => $result) {
    fwrite($result ? STDOUT : STDERR, ($result ? 'OK ' : 'FAIL ') . $name . PHP_EOL);
    $errors += (int) !$result;
}
fwrite(STDOUT, count($tests) . ' przypadków, błędów: ' . $errors . PHP_EOL);
exit($errors === 0 ? 0 : 1);
