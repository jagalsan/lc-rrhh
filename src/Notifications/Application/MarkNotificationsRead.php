<?php

declare(strict_types=1);

namespace LaCochera\Notifications\Application;

use LaCochera\Identity\Domain\User;
use LaCochera\Notifications\Domain\NotificationRepository;
use LaCochera\Shared\Domain\Clock;

final class MarkNotificationsRead
{
    public function __construct(
        private readonly NotificationRepository $notifications,
        private readonly Clock $clock,
    ) {
    }

    public function execute(User $user): void
    {
        $this->notifications->markAllRead($user->id, $this->clock->now());
    }
}
