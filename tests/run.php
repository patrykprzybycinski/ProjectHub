<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/src/controllers/AppController.php';
require_once dirname(__DIR__) . '/src/models/Project.php';
require_once dirname(__DIR__) . '/src/models/Task.php';
require_once dirname(__DIR__) . '/src/GanttTimeline.php';
require_once dirname(__DIR__) . '/src/GanttSchedule.php';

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
$timezone = new DateTimeZone('Europe/Warsaw');
$date = static fn (string $day): DateTimeImmutable => new DateTimeImmutable($day, $timezone);
$gantt = new GanttTimeline('day', $date('2027-03-29'));
$months = new GanttTimeline('month', $date('2028-02-20'));
$fullSchedule = (new GanttSchedule($timezone))->data(
    new Project(12, 'Projekt testowy', null, 'active', startDate: '2027-03-18'),
    [1 => ['name' => 'Realizacja', 'dueDate' => '2027-03-29']],
    [
        new Task(1, 12, null, 'Przygotowanie', 'done', $date('2027-03-23'), 1),
        new Task(2, 12, null, 'Publikacja', 'active', null, 1),
        new Task(3, 12, null, 'Zadanie bez etapu', 'active', null),
    ],
    'active',
);
$tests = [
    'Gantt obejmuje datę zakończenia paska' => abs($gantt->plot($date('2027-03-29'), $date('2027-03-29'))['width'] - 100 / 28) < 0.0001,
    'Gantt przycina zakres do widocznego okna' => $gantt->plot($date('2027-03-01'), $date('2027-03-28')) === null
        && $gantt->plot($date('2027-03-01'), $date('2027-04-04'))['continuesBefore'],
    'Gantt pokazuje pojedynczy termin jako znacznik' => $gantt->plot(null, $date('2027-04-01'))['shape'] === 'due',
    'luty przestępny zajmuje jedną kolumnę' => abs($months->position($date('2028-03-01')) - 100 / 12) < 0.0001,
    'Gantt zachowuje datę projektu i uzupełnia brakujący termin z etapu' => $fullSchedule['projectRow']['start'] == $date('2027-03-18')
        && $fullSchedule['projectRow']['due'] == $date('2027-03-29'),
    'filtr Gantta zachowuje postęp całego projektu i zadania bez etapu' => $fullSchedule['projectRow']['progress'] === 33
        && $fullSchedule['totals']['undated'] === 2
        && count($fullSchedule['groups'][1]['rows']) === 1
        && $fullSchedule['groups'][0]['title'] === 'Bez etapu',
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
