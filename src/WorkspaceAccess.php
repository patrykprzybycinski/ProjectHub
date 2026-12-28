<?php

declare(strict_types=1);

final readonly class WorkspaceAccess
{
    public const USER = 'USER';
    public const ADMIN = 'ADMIN';

    public function __construct(private int $userId, private string $role)
    {
    }

    public function canManageProject(?int $managerId): bool
    {
        return $this->role === self::ADMIN || ($this->role === self::USER && $managerId === $this->userId);
    }

    public function canMoveTask(?int $managerId, array $assignees): bool
    {
        return $this->canManageProject($managerId)
            || ($this->role === self::USER && isset($assignees[$this->userId]));
    }

    public function managerForNewProject(?int $requestedManagerId): ?int
    {
        return $this->role === self::ADMIN ? $requestedManagerId : $this->userId;
    }
}
