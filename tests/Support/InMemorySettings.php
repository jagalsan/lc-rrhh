<?php

declare(strict_types=1);

namespace LaCochera\Tests\Support;

use LaCochera\Notifications\Domain\NotificationSettings;
use LaCochera\Notifications\Domain\SettingsRepository;

final class InMemorySettings implements SettingsRepository
{
    private NotificationSettings $settings;

    public function __construct(?NotificationSettings $settings = null)
    {
        $this->settings = $settings ?? NotificationSettings::defaults();
    }

    public function notificationSettings(): NotificationSettings
    {
        return $this->settings;
    }

    public function saveNotificationSettings(NotificationSettings $settings): void
    {
        $this->settings = $settings;
    }
}
