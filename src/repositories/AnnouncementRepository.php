<?php

declare(strict_types=1);

final class AnnouncementRepository
{
    public function __construct(private PDO $database)
    {
    }

    /** @return list<array{title: string, message: string, created_at: string}> */
    public function findRecent(): array
    {
        return $this->database->query(
            'SELECT title, message, created_at FROM announcements ORDER BY id DESC LIMIT 10',
        )->fetchAll();
    }

    public function publish(int $authorId, string $title, string $message): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO announcements (author_id, title, message) VALUES (:author, :title, :message)',
        );
        $statement->execute(['author' => $authorId, 'title' => $title, 'message' => $message]);
    }
}
