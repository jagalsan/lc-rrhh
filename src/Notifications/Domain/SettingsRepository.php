<?php

declare(strict_types=1);

namespace LaCochera\Notifications\Domain;

interface SettingsRepository
{
    public function notificationSettings(): NotificationSettings;

    public function saveNotificationSettings(NotificationSettings $settings): void;
}
