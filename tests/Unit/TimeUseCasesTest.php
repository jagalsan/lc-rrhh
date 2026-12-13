<?php

declare(strict_types=1);

namespace LaCochera\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use LaCochera\Identity\Domain\Relationship;
use LaCochera\Identity\Domain\Role;
use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Domain\NotAuthorizedException;
use LaCochera\Tests\Support\FixedClock;
use LaCochera\Tests\Support\InMemoryTimeTracking;
use LaCochera\TimeTracking\Application\AuditedEntryWriter;
use LaCochera\TimeTracking\Application\ClockIn;
use LaCochera\TimeTracking\Application\ClockOut;
use LaCochera\TimeTracking\Application\CorrectTimeEntry;
use LaCochera\TimeTracking\Application\DecideTimeEntry;
use LaCochera\TimeTracking\Application\EndBreak;
use LaCochera\TimeTracking\Application\RegisterPastWorkday;
use LaCochera\TimeTracking\Application\StartBreak;
use LaCochera\TimeTracking\Domain\AuditAction;
use LaCochera\TimeTracking\Domain\EntryMode;
use LaCochera\TimeTracking\Domain\EntryStatus;
use LaCochera\TimeTracking\Domain\Exception\AlreadyClockedInException;
use LaCochera\TimeTracking\Domain\Exception\FutureWorkdayException;
use LaCochera\TimeTracking\Domain\Exception\NoOpenEntryException;
use LaCochera\TimeTracking\Domain\Exception\OverlappingTimeEntryException;
use LaCochera\TimeTracking\Domain\Exception\ReasonRequiredException;
use PHPUnit\Framework\TestCase;

final class TimeUseCasesTest extends TestCase
{
    private InMemoryTimeTracking $store;
    private FixedClock $clock;
    private AuditedEntryWriter $writer;

    protected function setUp(): void
    {
        $this->store = new InMemoryTimeTracking();
        $this->clock = new FixedClock(new DateTimeImmutable('2027-03-10 09:00:00', new DateTimeZone('Europe/Madrid')));
        $this->writer = new AuditedEntryWriter($this->store, $this->store, $this->store);
    }

    private function admin(): User
    {
        return new User(9, 'Admin', 'lc.admin', 'a@example.test', 'h', false, false, Role::Admin, Relationship::Partner, true, 1);
    }

    private function employee(): User
    {
        return new User(1, 'Emp', 'lc.emp', 'e@example.test', 'h', false, true, Role::Employee, Relationship::Employment, true, 1);
    }

    public function testClockInAndOutRecordAnAuditLineForEachChange(): void
    {
        (new ClockIn($this->store, $this->writer, $this->clock))->execute(1, EntryMode::Office);
        $this->clock->advanceMinutes(60);
        (new StartBreak($this->store, $this->writer, $this->clock))->execute(1);
        $this->clock->advanceMinutes(30);
        (new EndBreak($this->store, $this->writer, $this->clock))->execute(1);
        $this->clock->advanceMinutes(240);
        $closed = (new ClockOut($this->store, $this->writer, $this->clock))->execute(1);

        self::assertSame(EntryStatus::Closed, $closed->status);
        self::assertSame(30, $closed->breakMinutes);
        $actions = array_map(static fn ($r): AuditAction => $r->action, $this->store->forEntry($closed->id));
        self::assertSame([AuditAction::ClockIn, AuditAction::BreakStart, AuditAction::BreakEnd, AuditAction::ClockOut], $actions);
    }

    public function testCannotClockInTwiceOrOutWithoutAnOpenEntry(): void
    {
        $clockIn = new ClockIn($this->store, $this->writer, $this->clock);
        $clockIn->execute(1, EntryMode::Remote);
        try {
            $clockIn->execute(1, EntryMode::Remote);
            self::fail('Expected AlreadyClockedInException');
        } catch (AlreadyClockedInException) {
        }
        $this->expectException(NoOpenEntryException::class);
        (new ClockOut($this->store, $this->writer, $this->clock))->execute(2);
    }

    public function testPastWorkdayNeedsReasonAndWaitsForApproval(): void
    {
        $register = new RegisterPastWorkday($this->store, $this->writer, $this->clock);
        $date = LocalDate::fromString('2027-03-09');

        $entry = $register->execute(1, $date, '09:00', '17:00', 30, EntryMode::Office, ' Olvidé fichar ');

        self::assertSame(EntryStatus::PendingApproval, $entry->status);
        self::assertSame('Olvidé fichar', $this->store->forEntry($entry->id)[0]->reason);
        $this->expectException(ReasonRequiredException::class);
        $register->execute(1, LocalDate::fromString('2027-03-08'), '09:00', '17:00', 0, EntryMode::Office, '  ');
    }

    public function testPastWorkdayCannotBeInTheFutureOrOverlap(): void
    {
        $register = new RegisterPastWorkday($this->store, $this->writer, $this->clock);
        $register->execute(1, LocalDate::fromString('2027-03-09'), '09:00', '17:00', 0, EntryMode::Office, 'olvido');
        try {
            $register->execute(1, LocalDate::fromString('2027-03-09'), '16:00', '18:00', 0, EntryMode::Office, 'olvido');
            self::fail('Expected OverlappingTimeEntryException');
        } catch (OverlappingTimeEntryException) {
        }
        $this->expectException(FutureWorkdayException::class);
        $register->execute(1, LocalDate::fromString('2027-03-10'), '09:00', '18:00', 0, EntryMode::Office, 'futuro');
    }

    public function testAnAdminCanApproveTheirOwnEntryAndItIsRecorded(): void
    {
        $entry = (new RegisterPastWorkday($this->store, $this->writer, $this->clock))
            ->execute(9, LocalDate::fromString('2027-03-09'), '09:00', '17:00', 0, EntryMode::Office, 'olvido');

        $approved = (new DecideTimeEntry($this->store, $this->writer, $this->clock))->approve($this->admin(), $entry->id, '');

        self::assertSame(EntryStatus::Approved, $approved->status);
        $last = $this->store->forEntry($entry->id)[1];
        self::assertSame(AuditAction::Approve, $last->action);
        self::assertSame(9, $last->changedBy);
    }

    public function testEmployeesCannotDecideOrCorrect(): void
    {
        $entry = (new RegisterPastWorkday($this->store, $this->writer, $this->clock))
            ->execute(1, LocalDate::fromString('2027-03-09'), '09:00', '17:00', 0, EntryMode::Office, 'olvido');

        $this->expectException(NotAuthorizedException::class);
        (new DecideTimeEntry($this->store, $this->writer, $this->clock))->approve($this->employee(), $entry->id, '');
    }

    public function testCorrectionKeepsOldAndNewValuesInTheAudit(): void
    {
        (new ClockIn($this->store, $this->writer, $this->clock))->execute(1, EntryMode::Office);
        $correct = new CorrectTimeEntry($this->store, $this->writer, $this->clock);

        $corrected = $correct->execute($this->admin(), 1, LocalDate::fromString('2027-03-10'), '08:00', '16:00', 0, EntryMode::Remote, 'Corrección acordada');

        self::assertSame(EntryStatus::Closed, $corrected->status);
        $line = $this->store->forEntry(1)[1];
        self::assertSame(AuditAction::Correct, $line->action);
        self::assertSame('office', $line->old['mode'] ?? null);
        self::assertSame('remote', $line->new['mode'] ?? null);
        self::assertNull(((array) $line->old)['ended_at']);
        self::assertSame('Corrección acordada', $line->reason);
    }

    public function testCorrectionRequiresAReason(): void
    {
        (new ClockIn($this->store, $this->writer, $this->clock))->execute(1, EntryMode::Office);

        $this->expectException(ReasonRequiredException::class);
        (new CorrectTimeEntry($this->store, $this->writer, $this->clock))
            ->execute($this->admin(), 1, LocalDate::fromString('2027-03-10'), '08:00', '16:00', 0, EntryMode::Office, '');
    }
}
