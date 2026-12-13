<?php

declare(strict_types=1);

namespace LaCochera\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use LaCochera\TimeTracking\Domain\EntryMode;
use LaCochera\TimeTracking\Domain\EntryStatus;
use LaCochera\TimeTracking\Domain\Exception\BreakAlreadyStartedException;
use LaCochera\TimeTracking\Domain\Exception\InvalidTimeRangeException;
use LaCochera\TimeTracking\Domain\Exception\NoBreakInProgressException;
use LaCochera\TimeTracking\Domain\TimeEntry;
use PHPUnit\Framework\TestCase;

final class TimeEntryTest extends TestCase
{
    private function at(string $time): DateTimeImmutable
    {
        return new DateTimeImmutable("2027-03-02 {$time}", new DateTimeZone('Europe/Madrid'));
    }

    public function testClockInOpensAnEntryOnTheLocalDate(): void
    {
        $entry = TimeEntry::clockIn(1, $this->at('09:00'), EntryMode::Remote);

        self::assertTrue($entry->isOpen());
        self::assertSame('2027-03-02', $entry->workDate->toString());
    }

    public function testBreaksAreSubtractedFromWorkedTime(): void
    {
        $entry = TimeEntry::clockIn(1, $this->at('09:00'), EntryMode::Office)
            ->startBreak($this->at('14:00'))
            ->endBreak($this->at('14:30'))
            ->clockOut($this->at('18:00'));

        self::assertSame(30, $entry->breakMinutes);
        self::assertSame(8 * 60 + 30, $entry->workedMinutes($this->at('23:00')));
        self::assertSame(EntryStatus::Closed, $entry->status);
    }

    public function testClockOutDuringABreakClosesTheBreakFirst(): void
    {
        $entry = TimeEntry::clockIn(1, $this->at('09:00'), EntryMode::Office)
            ->startBreak($this->at('13:00'))
            ->clockOut($this->at('13:20'));

        self::assertSame(20, $entry->breakMinutes);
        self::assertFalse($entry->isOnBreak());
        self::assertSame(4 * 60, $entry->workedMinutes($this->at('20:00')));
    }

    public function testOpenEntryCountsUpToNowExcludingTheCurrentBreak(): void
    {
        $entry = TimeEntry::clockIn(1, $this->at('09:00'), EntryMode::Office)->startBreak($this->at('11:00'));

        self::assertSame(120, $entry->workedMinutes($this->at('12:00')));
    }

    public function testCannotStartTwoBreaksOrEndANonexistentOne(): void
    {
        $entry = TimeEntry::clockIn(1, $this->at('09:00'), EntryMode::Office);
        try {
            $entry->endBreak($this->at('10:00'));
            self::fail('Expected NoBreakInProgressException');
        } catch (NoBreakInProgressException) {
        }
        $this->expectException(BreakAlreadyStartedException::class);
        $entry->startBreak($this->at('10:00'))->startBreak($this->at('10:05'));
    }

    public function testManualEntriesAreRejectedWhenEndIsNotAfterStartOrBreakIsTooLong(): void
    {
        $this->expectException(InvalidTimeRangeException::class);
        TimeEntry::manual(1, $this->at('09:00'), $this->at('09:00'), 0, EntryMode::Office, 'forgot');
    }

    public function testManualEntriesStartPendingApproval(): void
    {
        $entry = TimeEntry::manual(1, $this->at('09:00'), $this->at('17:00'), 60, EntryMode::Office, 'forgot');

        self::assertSame(EntryStatus::PendingApproval, $entry->status);
        self::assertFalse($entry->countsTowardsHours());
        self::assertTrue($entry->decide(true)->countsTowardsHours());
        self::assertFalse($entry->decide(false)->countsTowardsHours());
    }

    public function testAmendClosesAnOpenEntryWhenAnEndIsGiven(): void
    {
        $entry = TimeEntry::clockIn(1, $this->at('09:00'), EntryMode::Office)
            ->amend($this->at('08:30'), $this->at('17:00'), 45, EntryMode::Remote);

        self::assertSame(EntryStatus::Closed, $entry->status);
        self::assertSame(EntryMode::Remote, $entry->mode);
        self::assertSame(465, $entry->workedMinutes($this->at('23:00')));
    }
}
