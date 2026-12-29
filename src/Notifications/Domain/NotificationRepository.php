<?php

declare(strict_types=1);

namespace LaCochera\Notifications\Domain;

use DateTimeImmutable;

interface NotificationRepository
{
    public function add(Notification $notification): void;

    /** @return list<Notification> newest first */
    public function forUser(int $userId, int $limit = 50): array;

    public function unreadCount(int $userId): int;

    public function markAllRead(int $userId, DateTimeImmutable $at): void;
}
