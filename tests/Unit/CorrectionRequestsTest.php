<?php

declare(strict_types=1);

namespace LaCochera\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use LaCochera\Identity\Domain\Role;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Domain\NotAuthorizedException;
use LaCochera\Tests\Support\FixedClock;
use LaCochera\Tests\Support\InMemoryCorrections;
use LaCochera\Tests\Support\InMemoryTimeTracking;
use LaCochera\Tests\Support\InMemoryUserDirectory;
use LaCochera\TimeTracking\Application\AuditedEntryWriter;
use LaCochera\TimeTracking\Application\CorrectionRequests;
use LaCochera\TimeTracking\Domain\AuditAction;
use LaCochera\TimeTracking\Domain\CorrectionRequest;
use LaCochera\TimeTracking\Domain\EntryMode;
use LaCochera\TimeTracking\Domain\Exception\CorrectionAlreadyRequestedException;
use LaCochera\TimeTracking\Domain\Exception\CorrectionNotPendingException;
use LaCochera\TimeTracking\Domain\Exception\InvalidTimeRangeException;
use LaCochera\TimeTracking\Domain\Exception\ReasonRequiredException;
use LaCochera\TimeTracking\Domain\TimeEntry;
use PHPUnit\Framework\TestCase;

final class CorrectionRequestsTest extends TestCase
{
    private InMemoryTimeTracking $store;
    private InMemoryCorrections $corrections;
    private InMemoryUserDirectory $users;
    private CorrectionRequests $service;

    protected function setUp(): void
    {
        $this->store = new InMemoryTimeTracking();
        $this->corrections = new InMemoryCorrections();
        $this->users = new InMemoryUserDirectory();
        $this->users->add(1, 'Chenoa');
        $this->users->add(2, 'Otra');
        $this->users->add(9, 'Alberto', Role::Admin);
        $clock = new FixedClock(new DateTimeImmutable('2027-03-10 12:00:00', new DateTimeZone('Europe/Madrid')));
        $this->service = new CorrectionRequests($this->store, $this->corrections, new AuditedEntryWriter($this->store, $this->store, $this->store), $this->store, $clock);
        $zone = new DateTimeZone('Europe/Madrid');
        $this->store->add(TimeEntry::clockIn(1, new DateTimeImmutable('2027-03-09 09:00', $zone), EntryMode::Office)->clockOut(new DateTimeImmutable('2027-03-09 15:00', $zone)));
    }

    private function request(int $userId = 1, string $reason = 'Salí a las 17:00'): CorrectionRequest
    {
        return $this->service->request($this->users->get($userId), 1, LocalDate::fromString('2027-03-09'), '09:00', '17:00', 30, EntryMode::Remote, $reason);
    }

    public function testRequestChangesNothingUntilAnAdminApproves(): void
    {
        $this->request();

        self::assertSame(6 * 60, $this->store->get(1)->workedMinutes(new DateTimeImmutable('2027-03-10')));
        self::assertCount(1, $this->service->pending($this->users->get(9)));
        self::assertCount(0, $this->store->forEntry(1));
    }

    public function testApprovalAppliesTheValuesAndAuditsWithTheEmployeeReason(): void
    {
        $request = $this->request();

        $this->service->approve($this->users->get(9), $request->id, 'Vale');

        $entry = $this->store->get(1);
        self::assertSame('17:00', $entry->endedAt?->format('H:i'));
        self::assertSame(EntryMode::Remote, $entry->mode);
        $line = $this->store->forEntry(1)[0];
        self::assertSame(AuditAction::Correct, $line->action);
        self::assertSame(9, $line->changedBy);
        self::assertStringContainsString('Salí a las 17:00', $line->reason);
        self::assertSame([], $this->service->pending($this->users->get(9)));
    }

    public function testRejectionKeepsTheEntryAndNeedsANote(): void
    {
        $request = $this->request();
        try {
            $this->service->reject($this->users->get(9), $request->id, ' ');
            self::fail('Expected ReasonRequiredException');
        } catch (ReasonRequiredException) {
        }

        $this->service->reject($this->users->get(9), $request->id, 'No coincide con el cierre');

        self::assertSame('15:00', $this->store->get(1)->endedAt?->format('H:i'));
        self::assertSame(AuditAction::CorrectionRejected, $this->store->forEntry(1)[0]->action);
        $this->expectException(CorrectionNotPendingException::class);
        $this->service->reject($this->users->get(9), $request->id, 'otra vez');
    }

    public function testOnlyTheOwnerCanRequestAndOnlyOncePerEntry(): void
    {
        try {
            $this->request(2);
            self::fail('Expected NotAuthorizedException');
        } catch (NotAuthorizedException) {
        }
        $this->request();
        $this->expectException(CorrectionAlreadyRequestedException::class);
        $this->request();
    }

    public function testReasonIsMandatoryAndOpenEntriesNeedAnEndTime(): void
    {
        try {
            $this->request(1, ' ');
            self::fail('Expected ReasonRequiredException');
        } catch (ReasonRequiredException) {
        }
        $this->store->add(TimeEntry::clockIn(2, new DateTimeImmutable('2027-03-10 09:00', new DateTimeZone('Europe/Madrid')), EntryMode::Office));

        $this->expectException(InvalidTimeRangeException::class);
        $this->service->request($this->users->get(2), 2, LocalDate::fromString('2027-03-10'), '09:00', '', 0, EntryMode::Office, 'x');
    }

    public function testAnOpenEntryCanBeCorrectedToCloseItAfterApproval(): void
    {
        $zone = new DateTimeZone('Europe/Madrid');
        $this->store->add(TimeEntry::clockIn(2, new DateTimeImmutable('2027-03-09 09:00', $zone), EntryMode::Office));
        $request = $this->service->request($this->users->get(2), 2, LocalDate::fromString('2027-03-09'), '09:00', '18:00', 30, EntryMode::Office, 'Se me olvidó fichar la salida');

        self::assertTrue($this->store->get(2)->isOpen());

        $this->service->approve($this->users->get(9), $request->id, '');

        $entry = $this->store->get(2);
        self::assertFalse($entry->isOpen());
        self::assertSame('18:00', $entry->endedAt?->format('H:i'));
        self::assertSame(8 * 60 + 30, $entry->workedMinutes(new DateTimeImmutable('2027-03-10', $zone)));
    }

    public function testEmployeesCannotDecide(): void
    {
        $request = $this->request();

        $this->expectException(NotAuthorizedException::class);
        $this->service->approve($this->users->get(1), $request->id, '');
    }
}
