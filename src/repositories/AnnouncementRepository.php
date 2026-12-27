<?php

declare(strict_types=1);

final class AnnouncementRepository
{
    public function __construct(private PDO $database)
    {
    }

    public function findRecent(): array
    {
        return $this->database->query(
            'SELECT title, message, font, formatting, created_at FROM announcements ORDER BY id DESC LIMIT 10',
        )->fetchAll();
    }

    public function publish(int $authorId, string $title, string $message, string $font, array $formatting): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO announcements (author_id, title, message, font, formatting)
             VALUES (:author, :title, :message, :font, CAST(:formatting AS jsonb))',
        );
        $statement->execute([
            'author' => $authorId, 'title' => $title, 'message' => $message, 'font' => $font,
            'formatting' => $formatting === [] ? null : json_encode($formatting, JSON_THROW_ON_ERROR),
        ]);
    }
}
