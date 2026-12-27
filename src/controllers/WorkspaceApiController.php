<?php

declare(strict_types=1);

require_once __DIR__ . '/AppController.php';
require_once dirname(__DIR__) . '/repositories/ProjectRepository.php';
require_once dirname(__DIR__) . '/repositories/TaskRepository.php';

final class WorkspaceApiController extends AppController
{
    public function __construct(
        private Closure $getProjectRepository,
        private Closure $getTaskRepository,
    ) {
    }

    public function projects(): void
    {
        $this->respond($this->projectData());
    }

    public function tasks(): void
    {
        $this->respond($this->taskData());
    }

    public function searchProjects(): void
    {
        $this->search($this->projectData(...));
    }

    public function searchTasks(): void
    {
        $this->search($this->taskData(...));
    }

    private function search(Closure $getItems): void
    {
        $body = file_get_contents('php://input');
        $payload = json_decode($body === false ? '' : $body);
        $query = $payload->query ?? null;

        if (!is_string($query) || trim($query) === '' || str_contains($query, "\0")) {
            $this->respond(['error' => 'Podaj niepuste pole „query” w obiekcie JSON.'], 400);
            return;
        }

        $this->respond($getItems(trim($query)));
    }

    private function respond(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    private function projectData(?string $title = null): array
    {
        $repository = ($this->getProjectRepository)();
        return array_map(static fn (Project $project): array => [
            'id' => $project->getId(),
            'name' => $project->getTitle(),
            'description' => $project->getDescription(),
            'status' => $project->getStatusLabel(),
            'statusCode' => $project->getStatus(),
            'progress' => $project->getStatus() === 'completed' ? 100 : null,
            'state' => $project->getState(),
            'url' => '/projects/' . $project->getId(),
            'createdAt' => $project->getCreatedAt()?->format(DATE_ATOM),
            'updatedAt' => $project->getUpdatedAt()?->format(DATE_ATOM),
        ], $repository->findAll($title));
    }

    private function taskData(?string $title = null): array
    {
        return array_map(static fn (Task $task): array => [
            'id' => $task->id,
            'title' => $task->title,
            'status' => $task->getStatusLabel(),
            'state' => $task->status,
            'date' => $task->dueDate?->format('d.m.Y') ?? 'Brak terminu',
            'dueDate' => $task->dueDate?->format('Y-m-d'),
            'startDate' => $task->startDate?->format('Y-m-d'),
            'description' => $task->description,
            'estimateHours' => $task->estimateHours === null ? null : (float) $task->estimateHours,
            'priority' => $task->priority,
            'projectId' => $task->projectId,
            'projectTitle' => $task->projectTitle,
        ], ($this->getTaskRepository)()->findAll(title: $title));
    }
}
