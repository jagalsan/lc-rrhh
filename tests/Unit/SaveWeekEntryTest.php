<?php

declare(strict_types=1);

namespace LaCochera\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Domain\NotAuthorizedException;
use LaCochera\Tests\Support\FixedClock;
use LaCochera\Tests\Support\InMemoryCorrections;
use LaCochera\Tests\Support\InMemoryTimeTracking;
use LaCochera\Tests\Support\InMemoryUserDirectory;
use LaCochera\TimeTracking\Application\AuditedEntryWriter;
use LaCochera\TimeTracking\Application\SaveWeekEntry;
use LaCochera\TimeTracking\Domain\AuditAction;
use LaCochera\TimeTracking\Domain\EntryMode;
use LaCochera\TimeTracking\Domain\EntryStatus;
use LaCochera\TimeTracking\Domain\Exception\FutureWorkdayException;
use LaCochera\TimeTracking\Domain\Exception\ReasonRequiredException;
use LaCochera\TimeTracking\Domain\TimeEntry;
use PHPUnit\Framework\TestCase;

final class SaveWeekEntryTest extends TestCase
{
    private const ZONE = 'Europe/Madrid';

    private InMemoryTimeTracking $store;
    private InMemoryCorrections $corrections;
    private InMemoryUserDirectory $users;
    private SaveWeekEntry $service;

    protected function setUp(): void
    {
        $this->store = new InMemoryTimeTracking();
        $this->corrections = new InMemoryCorrections();
        $this->users = new InMemoryUserDirectory();
        $this->users->add(1, 'Chenoa');
        $this->users->add(2, 'Otra');
        $clock = new FixedClock(new DateTimeImmutable('2027-03-12 12:00:00', new DateTimeZone(self::ZONE)));
        $this->service = new SaveWeekEntry($this->store, $this->corrections, new AuditedEntryWriter($this->store, $this->store, $this->store), $clock);
    }

    private function tuesday(): LocalDate
    {
        return LocalDate::fromString('2027-03-09');
    }

    public function testCreatesAMissingDayWithoutReason(): void
    {
        $entry = $this->service->execute($this->users->get(1), null, $this->tuesday(), '08:00', '18:00', 60, EntryMode::Office, false, '');

        self::assertSame(9 * 60, $entry->workedMinutes(new DateTimeImmutable('2027-03-12')));
        self::assertSame(EntryStatus::PendingApproval, $entry->status);
        self::assertSame(AuditAction::ManualCreate, $this->store->forEntry(1)[0]->action);
    }

    public function testEditingExistingNeedsIncidenceAndReason(): void
    {
        $zone = new DateTimeZone(self::ZONE);
        $this->store->add(TimeEntry::clockIn(1, new DateTimeImmutable('2027-03-09 09:00', $zone), EntryMode::Office)->clockOut(new DateTimeImmutable('2027-03-09 15:00', $zone)));
        $user = $this->users->get(1);

        try {
            $this->service->execute($user, 1, $this->tuesday(), '09:00', '18:00', 0, EntryMode::Office, false, 'se me olvidó');
            self::fail('Incidence flag should be required');
        } catch (ReasonRequiredException) {
        }
        try {
            $this->service->execute($user, 1, $this->tuesday(), '09:00', '18:00', 0, EntryMode::Office, true, '  ');
            self::fail('Reason should be required');
        } catch (ReasonRequiredException) {
        }
        self::assertSame('15:00', $this->store->get(1)->endedAt?->format('H:i'));
    }

    public function testEditingAppliesAndAudits(): void
    {
        $zone = new DateTimeZone(self::ZONE);
        $this->store->add(TimeEntry::clockIn(1, new DateTimeImmutable('2027-03-09 09:00', $zone), EntryMode::Office)->clockOut(new DateTimeImmutable('2027-03-09 15:00', $zone)));

        $entry = $this->service->execute($this->users->get(1), 1, $this->tuesday(), '08:00', '18:00', 60, EntryMode::Remote, true, 'Fiché mal la salida');

        self::assertSame('18:00', $entry->endedAt?->format('H:i'));
        self::assertSame(EntryMode::Remote, $entry->mode);
        $line = $this->store->forEntry(1)[0];
        self::assertSame(AuditAction::Correct, $line->action);
        self::assertSame(1, $line->changedBy);
        self::assertSame('Fiché mal la salida', $line->reason);
    }

    public function testEditingAnOpenEntryClosesIt(): void
    {
        $zone = new DateTimeZone(self::ZONE);
        $this->store->add(TimeEntry::clockIn(1, new DateTimeImmutable('2027-03-09 09:00', $zone), EntryMode::Office));

        $entry = $this->service->execute($this->users->get(1), 1, $this->tuesday(), '09:00', '17:00', 30, EntryMode::Office, true, 'Se quedó abierto');

        self::assertFalse($entry->isOpen());
        self::assertSame('17:00', $entry->endedAt?->format('H:i'));
    }

    public function testCannotTouchAnothersEntry(): void
    {
        $zone = new DateTimeZone(self::ZONE);
        $this->store->add(TimeEntry::clockIn(1, new DateTimeImmutable('2027-03-09 09:00', $zone), EntryMode::Office)->clockOut(new DateTimeImmutable('2027-03-09 15:00', $zone)));

        $this->expectException(NotAuthorizedException::class);
        $this->service->execute($this->users->get(2), 1, $this->tuesday(), '09:00', '18:00', 0, EntryMode::Office, true, 'x');
    }

    public function testRejectsFutureAndOverlapping(): void
    {
        $user = $this->users->get(1);
        try {
            $this->service->execute($user, null, LocalDate::fromString('2027-03-13'), '09:00', '15:00', 0, EntryMode::Office, false, '');
            self::fail('Future date should fail');
        } catch (FutureWorkdayException) {
        }

        $zone = new DateTimeZone(self::ZONE);
        $this->store->add(TimeEntry::clockIn(1, new DateTimeImmutable('2027-03-09 09:00', $zone), EntryMode::Office)->clockOut(new DateTimeImmutable('2027-03-09 15:00', $zone)));

        $this->expectException(\LaCochera\TimeTracking\Domain\Exception\OverlappingTimeEntryException::class);
        $this->service->execute($user, null, $this->tuesday(), '10:00', '16:00', 0, EntryMode::Office, false, '');
    }
}
