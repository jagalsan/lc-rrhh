<?php

declare(strict_types=1);

namespace LaCochera\Tests\Support;

use DateTimeImmutable;
use LaCochera\Notifications\Domain\Notification;
use LaCochera\Notifications\Domain\NotificationRepository;

final class InMemoryNotifications implements NotificationRepository
{
    /** @var array<int, Notification> */
    private array $notifications = [];
    private int $nextId = 1;

    public function add(Notification $notification): void
    {
        if ($notification->dedupeKey !== null) {
            foreach ($this->notifications as $existing) {
                if ($existing->dedupeKey === $notification->dedupeKey) {
                    return;
                }
            }
        }
        $this->notifications[$this->nextId] = new Notification(
            $this->nextId,
            $notification->userId,
            $notification->type,
            $notification->body,
            $notification->url,
            $notification->createdAt,
            null,
            $notification->dedupeKey,
        );
        $this->nextId++;
    }

    public function forUser(int $userId, int $limit = 50): array
    {
        return array_values(array_filter(
            array_reverse($this->notifications, true),
            static fn (Notification $n): bool => $n->userId === $userId,
        ));
    }

    public function unreadCount(int $userId): int
    {
        return count(array_filter(
            $this->notifications,
            static fn (Notification $n): bool => $n->userId === $userId && $n->isUnread(),
        ));
    }

    public function markAllRead(int $userId, DateTimeImmutable $at): void
    {
        foreach ($this->notifications as $id => $notification) {
            if ($notification->userId === $userId && $notification->isUnread()) {
                $this->notifications[$id] = new Notification(
                    $id,
                    $notification->userId,
                    $notification->type,
                    $notification->body,
                    $notification->url,
                    $notification->createdAt,
                    $at,
                    $notification->dedupeKey,
                );
            }
        }
    }
}
