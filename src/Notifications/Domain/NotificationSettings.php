<?php

declare(strict_types=1);

namespace LaCochera\Notifications\Domain;

use LaCochera\Notifications\Domain\Exception\InvalidSettingsException;

final class NotificationSettings
{
    public function __construct(
        public readonly bool $missingClockIn,
        public readonly int $missingClockInHour,
        public readonly bool $openEntry,
        public readonly int $openEntryHours,
        public readonly bool $sendEmails,
    ) {
        if ($missingClockInHour < 6 || $missingClockInHour > 23) {
            throw new InvalidSettingsException('La hora del aviso de fichaje debe estar entre 6 y 23.');
        }
        if ($openEntryHours < 1 || $openEntryHours > 72) {
            throw new InvalidSettingsException('El aviso de fichaje abierto debe estar entre 1 y 72 horas.');
        }
    }

    public static function defaults(): self
    {
        return new self(true, 10, true, 12, true);
    }

    /** @param array<string, string> $stored */
    public static function fromStored(array $stored): self
    {
        $defaults = self::defaults();

        return new self(
            ($stored['notify_missing_clock_in'] ?? (string) (int) $defaults->missingClockIn) === '1',
            (int) ($stored['missing_clock_in_hour'] ?? (string) $defaults->missingClockInHour),
            ($stored['notify_open_entry'] ?? (string) (int) $defaults->openEntry) === '1',
            (int) ($stored['open_entry_hours'] ?? (string) $defaults->openEntryHours),
            ($stored['notification_emails'] ?? (string) (int) $defaults->sendEmails) === '1',
        );
    }

    /** @return array<string, string> */
    public function toStored(): array
    {
        return [
            'notify_missing_clock_in' => (string) (int) $this->missingClockIn,
            'missing_clock_in_hour' => (string) $this->missingClockInHour,
            'notify_open_entry' => (string) (int) $this->openEntry,
            'open_entry_hours' => (string) $this->openEntryHours,
            'notification_emails' => (string) (int) $this->sendEmails,
        ];
    }
}
