<?php

declare(strict_types=1);

namespace LaCochera\Notifications\Application;

use LaCochera\Identity\Domain\User;
use LaCochera\Notifications\Domain\NotificationSettings;
use LaCochera\Notifications\Domain\SettingsRepository;

final class SaveNotificationSettings
{
    public function __construct(private readonly SettingsRepository $settings)
    {
    }

    public function current(User $admin): NotificationSettings
    {
        $admin->assertAdmin();

        return $this->settings->notificationSettings();
    }

    public function execute(User $admin, NotificationSettings $settings): void
    {
        $admin->assertAdmin();
        $this->settings->saveNotificationSettings($settings);
    }
}
