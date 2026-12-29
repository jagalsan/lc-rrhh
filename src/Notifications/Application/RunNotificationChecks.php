<?php

declare(strict_types=1);

namespace LaCochera\Notifications\Application;

use LaCochera\Notifications\Domain\NotifiableUser;
use LaCochera\Notifications\Domain\Notification;
use LaCochera\Notifications\Domain\NotificationRepository;
use LaCochera\Notifications\Domain\SettingsRepository;
use LaCochera\Notifications\Domain\WorkdayChecks;
use LaCochera\Shared\Domain\Clock;
use LaCochera\Shared\Domain\EmailMessage;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Domain\Mailer;
use Throwable;

/** Daily checks run by cron: bell notification plus optional email per alert. */
final class RunNotificationChecks
{
    public function __construct(
        private readonly WorkdayChecks $checks,
        private readonly NotificationRepository $notifications,
        private readonly SettingsRepository $settings,
        private readonly Mailer $mailer,
        private readonly Clock $clock,
        private readonly string $baseUrl,
    ) {
    }

    /** @return int notifications created */
    public function run(): int
    {
        $settings = $this->settings->notificationSettings();
        $now = $this->clock->now();
        $created = 0;

        if ($settings->openEntry) {
            $cutoff = $now->modify("-{$settings->openEntryHours} hours");
            foreach ($this->checks->staleOpenEntries($cutoff) as $entry) {
                $created += $this->notify(
                    $entry->user->id,
                    'open_entry',
                    "Tu fichaje del {$entry->workDate->display()} sigue abierto. Revisa la hora de salida o pide una corrección.",
                    '/time/entry?id=' . $entry->entryId,
                    "open_entry:{$entry->entryId}:{$now->format('Ymd')}",
                    $entry->user,
                );
            }
        }

        if ($settings->missingClockIn && (int) $now->format('G') >= $settings->missingClockInHour) {
            $today = LocalDate::of($now);
            foreach ($this->checks->expectedOn($today) as $user) {
                if ($this->checks->hasEntryOn($user->id, $today)) {
                    continue;
                }
                $created += $this->notify(
                    $user->id,
                    'missing_clock_in',
                    'Hoy es laborable para ti y aún no has fichado la entrada.',
                    '/',
                    "missing_clock_in:{$user->id}:{$now->format('Ymd')}",
                    $user,
                );
            }
        }

        return $created;
    }

    private function notify(int $userId, string $type, string $body, string $url, string $dedupeKey, ?NotifiableUser $recipient = null): int
    {
        $before = $this->notifications->unreadCount($userId);
        $this->notifications->add(new Notification(0, $userId, $type, $body, $url, $this->clock->now(), null, $dedupeKey));
        // Duplicate dedupe key: the insert was ignored, so do not send the email again today.
        if ($this->notifications->unreadCount($userId) === $before) {
            return 0;
        }

        if ($recipient !== null && $this->settings->notificationSettings()->sendEmails) {
            $this->sendMail($recipient, $body, $url);
        }

        return 1;
    }

    private function sendMail(NotifiableUser $recipient, string $body, string $url): void
    {
        try {
            $this->mailer->send(new EmailMessage(
                $recipient->email,
                'La Cochera Horarios: ' . $body,
                "Hola, {$recipient->name}:\n\n{$body}\n\nEntra en {$this->baseUrl}{$url}\n\nLa Cochera Studio",
                'notification',
                $recipient->id,
            ));
        } catch (Throwable) {
            // A misconfigured mailbox must not abort the rest of the checks.
        }
    }
}
