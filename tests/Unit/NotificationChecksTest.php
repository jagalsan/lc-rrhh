<?php

declare(strict_types=1);

namespace LaCochera\Tests\Unit;

use DateTimeImmutable;
use LaCochera\Notifications\Application\MarkNotificationsRead;
use LaCochera\Notifications\Application\RunNotificationChecks;
use LaCochera\Notifications\Domain\NotifiableUser;
use LaCochera\Notifications\Domain\NotificationSettings;
use LaCochera\Notifications\Domain\OpenEntry;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Tests\Support\FixedClock;
use LaCochera\Tests\Support\InMemoryMailer;
use LaCochera\Tests\Support\InMemoryNotifications;
use LaCochera\Tests\Support\InMemorySettings;
use LaCochera\Tests\Support\InMemoryUserDirectory;
use LaCochera\Tests\Support\InMemoryWorkdayChecks;
use PHPUnit\Framework\TestCase;

final class NotificationChecksTest extends TestCase
{
    private InMemoryWorkdayChecks $checks;
    private InMemoryNotifications $notifications;
    private InMemorySettings $settings;
    private InMemoryMailer $mailer;
    private FixedClock $clock;
    private RunNotificationChecks $run;

    protected function setUp(): void
    {
        $this->checks = new InMemoryWorkdayChecks();
        $this->notifications = new InMemoryNotifications();
        $this->settings = new InMemorySettings();
        $this->mailer = new InMemoryMailer();
        $this->clock = new FixedClock(new DateTimeImmutable('2026-12-29 11:00:00'));
        $this->run = new RunNotificationChecks(
            $this->checks,
            $this->notifications,
            $this->settings,
            $this->mailer,
            $this->clock,
            'https://lctime.example',
        );
    }

    private function chenoa(): NotifiableUser
    {
        return new NotifiableUser(2, 'Chenoa', 'chenoa@example.com');
    }

    public function testMissingClockInNotifiesAndEmails(): void
    {
        $this->checks->expected = [$this->chenoa()];

        self::assertSame(1, $this->run->run());
        self::assertSame(1, $this->notifications->unreadCount(2));
        self::assertCount(1, $this->mailer->sent);
        self::assertSame('chenoa@example.com', $this->mailer->sent[0]->to);
    }

    public function testMissingClockInSkipsUsersWhoAlreadyClocked(): void
    {
        $this->checks->expected = [$this->chenoa()];
        $this->checks->withEntries = [2];

        self::assertSame(0, $this->run->run());
        self::assertCount(0, $this->mailer->sent);
    }

    public function testMissingClockInWaitsUntilConfiguredHour(): void
    {
        $this->clock = new FixedClock(new DateTimeImmutable('2026-12-29 08:30:00'));
        $this->run = new RunNotificationChecks(
            $this->checks,
            $this->notifications,
            $this->settings,
            $this->mailer,
            $this->clock,
            'https://lctime.example',
        );
        $this->checks->expected = [$this->chenoa()];

        self::assertSame(0, $this->run->run());
    }

    public function testStaleOpenEntryNotifiesOwner(): void
    {
        $this->checks->stale = [new OpenEntry(
            41,
            $this->chenoa(),
            LocalDate::fromString('2026-12-28'),
            new DateTimeImmutable('2026-12-28 09:00:00'),
        )];

        self::assertSame(1, $this->run->run());
        $items = $this->notifications->forUser(2);
        self::assertSame('open_entry', $items[0]->type);
        self::assertSame('/time/entry?id=41', $items[0]->url);
        self::assertCount(1, $this->mailer->sent);
    }

    public function testRunningTwiceTheSameDayDoesNotDuplicate(): void
    {
        $this->checks->expected = [$this->chenoa()];

        self::assertSame(1, $this->run->run());
        self::assertSame(0, $this->run->run());
        self::assertCount(1, $this->mailer->sent);
    }

    public function testDisabledChecksDoNothing(): void
    {
        $this->settings->saveNotificationSettings(new NotificationSettings(false, 10, false, 12, true));
        $this->checks->expected = [$this->chenoa()];
        $this->checks->stale = [new OpenEntry(
            41,
            $this->chenoa(),
            LocalDate::fromString('2026-12-28'),
            new DateTimeImmutable('2026-12-28 09:00:00'),
        )];

        self::assertSame(0, $this->run->run());
    }

    public function testDisabledEmailStillCreatesBellNotification(): void
    {
        $this->settings->saveNotificationSettings(new NotificationSettings(true, 10, true, 12, false));
        $this->checks->expected = [$this->chenoa()];

        self::assertSame(1, $this->run->run());
        self::assertSame(1, $this->notifications->unreadCount(2));
        self::assertCount(0, $this->mailer->sent);
    }

    public function testMarkAllReadClearsUnread(): void
    {
        $this->checks->expected = [$this->chenoa()];
        $this->run->run();

        $user = (new InMemoryUserDirectory())->add(2, 'Chenoa');
        (new MarkNotificationsRead($this->notifications, $this->clock))->execute($user);

        self::assertSame(0, $this->notifications->unreadCount(2));
    }
}
