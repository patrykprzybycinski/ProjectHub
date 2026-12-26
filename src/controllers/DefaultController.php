<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';


final class DefaultController extends AppController
{
    public function index(): void
    {
        $destination = isset($_SESSION['user_id']) ? '/dashboard' : '/login';
        header('Location: ' . $destination, true, 303);
    }

    public function notFound(): void
    {
        $this->render('not-found', [
            'pageTitle' => 'Nie znaleziono strony',
        ]);
    }

    public function serverError(): void
    {
        $this->render('server-error', ['pageTitle' => 'Błąd serwera']);
    }
}
