<?php

declare(strict_types=1);

$routing->get('/projects', ProjectController::class, 'index');
$routing->get('/projects/new', ProjectController::class, 'create');
$routing->post('/projects', ProjectController::class, 'store');
$routing->get('/projects/{id}', ProjectController::class, 'show');
$routing->get('/projects/{id}/stages/{stage}', ProjectController::class, 'board');
$routing->get('/projects/{id}/stages/{stage}/tasks/new', TaskController::class, 'create');
$routing->post('/projects/{id}/stages/{stage}/tasks', TaskController::class, 'store');
$routing->post('/projects/{id}/stages/{stage}/tasks/{taskId}/move', ProjectController::class, 'moveTask');
$routing->get('/projects/{id}/edit', ProjectController::class, 'edit');
$routing->post('/projects/{id}/update', ProjectController::class, 'update');
$routing->get('/projects/{id}/cancel', ProjectController::class, 'confirmCancel');
$routing->post('/projects/{id}/cancel', ProjectController::class, 'cancel');
$routing->post('/projects/{id}/delete', ProjectController::class, 'delete');
$routing->get('/', DefaultController::class, 'index', requiresLogin: false);
$routing->get('/login', AuthController::class, 'showLogin', requiresLogin: false);
$routing->post('/login', AuthController::class, 'login', requiresLogin: false);
$routing->get('/register', AuthController::class, 'showRegister', requiresLogin: false);
$routing->post('/register', AuthController::class, 'register', requiresLogin: false);
$routing->post('/logout', AuthController::class, 'logout', requiresLogin: false);
$routing->get('/settings', AuthController::class, 'showSettings');
$routing->post('/settings/profile', AuthController::class, 'saveProfile');
$routing->post('/settings/notifications', AuthController::class, 'saveNotifications');
$routing->post('/settings/password', AuthController::class, 'changePassword');
$routing->get('/forgot-password', AuthController::class, 'showForgotPassword', requiresLogin: false);
$routing->post('/forgot-password', AuthController::class, 'sendResetLink', requiresLogin: false);
$routing->get('/reset-password', AuthController::class, 'showResetPassword', requiresLogin: false);
$routing->post('/reset-password', AuthController::class, 'resetPassword', requiresLogin: false);
$routing->get('/dashboard', DashboardController::class, 'index');
$routing->post('/dashboard/announcements', DashboardController::class, 'publishAnnouncement');
$routing->get('/tasks', TaskController::class, 'index');
$routing->get('/tasks/{taskId}', TimeEntryController::class, 'showTask');
$routing->post('/tasks/{taskId}/time', TimeEntryController::class, 'storeForTask');
$routing->get('/tasks/{id}/edit', TaskController::class, 'edit');
$routing->post('/tasks/{id}/update', TaskController::class, 'update');
$routing->get('/time', TimeEntryController::class, 'index');
$routing->get('/time/{id}/edit', TimeEntryController::class, 'edit');
$routing->post('/time/{id}/update', TimeEntryController::class, 'update');
$routing->get('/time/{id}/delete', TimeEntryController::class, 'confirmDelete');
$routing->post('/time/{id}/delete', TimeEntryController::class, 'delete');

$routing->get('/api/projects', WorkspaceApiController::class, 'projects');
$routing->post('/api/projects/search', WorkspaceApiController::class, 'searchProjects');
$routing->get('/api/tasks', WorkspaceApiController::class, 'tasks');
$routing->post('/api/tasks/search', WorkspaceApiController::class, 'searchTasks');
