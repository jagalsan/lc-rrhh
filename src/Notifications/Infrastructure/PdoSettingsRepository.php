<?php

declare(strict_types=1);

namespace LaCochera\Notifications\Infrastructure;

use LaCochera\Notifications\Domain\NotificationSettings;
use LaCochera\Notifications\Domain\SettingsRepository;
use PDO;

final class PdoSettingsRepository implements SettingsRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function notificationSettings(): NotificationSettings
    {
        $rows = $this->pdo->query('SELECT setting_key, setting_value FROM app_settings');
        $stored = [];
        foreach ($rows === false ? [] : $rows->fetchAll() as $row) {
            $stored[(string) $row['setting_key']] = (string) $row['setting_value'];
        }

        return NotificationSettings::fromStored($stored);
    }

    public function saveNotificationSettings(NotificationSettings $settings): void
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO app_settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        foreach ($settings->toStored() as $key => $value) {
            $statement->execute([$key, $value]);
        }
    }
}
