<?php

declare(strict_types=1);

namespace LaCochera\Notifications\Application;

use LaCochera\Identity\Domain\User;
use LaCochera\Notifications\Domain\Notification;
use LaCochera\Notifications\Domain\NotificationRepository;

final class ListNotifications
{
    public function __construct(private readonly NotificationRepository $notifications)
    {
    }

    /** @return array{items: list<Notification>, unread: int} */
    public function execute(User $user): array
    {
        return [
            'items' => $this->notifications->forUser($user->id),
            'unread' => $this->notifications->unreadCount($user->id),
        ];
    }

    public function unreadCount(User $user): int
    {
        return $this->notifications->unreadCount($user->id);
    }
}
