<?php

declare(strict_types=1);

namespace LaCochera\Notifications\Infrastructure;

use DateTimeImmutable;
use LaCochera\Notifications\Domain\Notification;
use LaCochera\Notifications\Domain\NotificationRepository;
use LaCochera\Shared\Infrastructure\DatabaseTime;
use PDO;

final class PdoNotificationRepository implements NotificationRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function add(Notification $notification): void
    {
        $this->pdo->prepare(
            'INSERT IGNORE INTO notifications (user_id, type, body, url, dedupe_key, created_at)
             VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([
            $notification->userId,
            $notification->type,
            $notification->body,
            $notification->url,
            $notification->dedupeKey,
            DatabaseTime::toDatabase($notification->createdAt),
        ]);
    }

    public function forUser(int $userId, int $limit = 50): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, user_id, type, body, url, dedupe_key, created_at, read_at
             FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT ?'
        );
        $statement->bindValue(1, $userId, PDO::PARAM_INT);
        $statement->bindValue(2, $limit, PDO::PARAM_INT);
        $statement->execute();

        return array_values(array_map($this->hydrate(...), $statement->fetchAll()));
    }

    public function unreadCount(int $userId): int
    {
        $statement = $this->pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL');
        $statement->execute([$userId]);

        return (int) $statement->fetchColumn();
    }

    public function markAllRead(int $userId, DateTimeImmutable $at): void
    {
        $this->pdo->prepare('UPDATE notifications SET read_at = ? WHERE user_id = ? AND read_at IS NULL')
            ->execute([DatabaseTime::toDatabase($at), $userId]);
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): Notification
    {
        return new Notification(
            (int) $row['id'],
            (int) $row['user_id'],
            (string) $row['type'],
            (string) $row['body'],
            $row['url'] === null ? null : (string) $row['url'],
            DatabaseTime::fromDatabase((string) $row['created_at']),
            $row['read_at'] === null ? null : DatabaseTime::fromDatabase((string) $row['read_at']),
            $row['dedupe_key'] === null ? null : (string) $row['dedupe_key'],
        );
    }
}
