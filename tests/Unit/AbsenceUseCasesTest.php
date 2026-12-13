<?php

declare(strict_types=1);

namespace LaCochera\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use LaCochera\Absences\Application\AbsencePlanner;
use LaCochera\Absences\Application\AbsenceRequest;
use LaCochera\Absences\Application\CancelAbsence;
use LaCochera\Absences\Application\DecideAbsence;
use LaCochera\Absences\Application\GetVacationBalance;
use LaCochera\Absences\Application\RequestAbsence;
use LaCochera\Absences\Application\ResolveAbsenceCancellation;
use LaCochera\Absences\Domain\AbsenceStatus;
use LaCochera\Absences\Domain\DayKind;
use LaCochera\Absences\Domain\Exception\AnnualLimitExceededException;
use LaCochera\Absences\Domain\Exception\InvalidAbsenceException;
use LaCochera\Absences\Domain\Exception\InvalidAbsenceStateException;
use LaCochera\Absences\Domain\Exception\KinshipRequiredException;
use LaCochera\Absences\Domain\Exception\NoDaysToRequestException;
use LaCochera\Absences\Domain\Exception\OverlappingAbsenceException;
use LaCochera\Absences\Domain\Kinship;
use LaCochera\Identity\Domain\Relationship;
use LaCochera\Identity\Domain\Role;
use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Domain\NotAuthorizedException;
use LaCochera\Tests\Support\FixedClock;
use LaCochera\Tests\Support\FixedHolidays;
use LaCochera\Tests\Support\InMemoryAbsences;
use LaCochera\Tests\Support\InMemoryAbsenceTypes;
use PHPUnit\Framework\TestCase;

final class AbsenceUseCasesTest extends TestCase
{
    private InMemoryAbsenceTypes $types;
    private InMemoryAbsences $absences;
    private FixedClock $clock;
    private RequestAbsence $request;

    protected function setUp(): void
    {
        $this->types = new InMemoryAbsenceTypes();
        $this->absences = new InMemoryAbsences($this->types);
        $this->clock = new FixedClock(new DateTimeImmutable('2027-03-10 09:00:00', new DateTimeZone('Europe/Madrid')));
        $planner = new AbsencePlanner($this->types, $this->absences, $this->absences, new FixedHolidays([LocalDate::fromString('2027-08-16')]), $this->clock);
        $this->request = new RequestAbsence($planner, $this->absences, $this->absences);
    }

    private function user(int $id, Role $role = Role::Employee): User
    {
        return new User($id, "Persona {$id}", "lc.p{$id}", "p{$id}@example.test", 'h', false, true, $role, Relationship::Employment, true, 1, null, null, 40.0, [1, 2, 3, 4, 5], 30.0);
    }

    private function request(int $typeId, string $start, ?string $end, string $reason = '', ?Kinship $kinship = null, bool $travel = false): AbsenceRequest
    {
        return new AbsenceRequest($typeId, LocalDate::fromString($start), $end === null ? null : LocalDate::fromString($end), false, false, $reason, $kinship, $travel);
    }

    public function testVacationRequestIsPricedInNaturalDaysAndWaitsForApproval(): void
    {
        $vacation = $this->types->addType('Vacaciones', DayKind::Natural, 30.0, true);

        $planned = $this->request->execute($this->user(1), $this->request($vacation->id, '2027-08-10', '2027-08-20'));

        self::assertSame(11.0, $planned->absence->days);
        self::assertSame(AbsenceStatus::Pending, $planned->absence->status);
        self::assertSame(['requested:1'], $this->absences->notifications);
    }

    public function testWorkingDayTypesSkipWeekendsAndHolidays(): void
    {
        $permit = $this->types->addType('Mudanza');

        $planned = $this->request->execute($this->user(1), $this->request($permit->id, '2027-08-10', '2027-08-20'));

        self::assertSame(8.0, $planned->absence->days);
    }

    public function testRangeWithoutWorkingDaysIsRejected(): void
    {
        $permit = $this->types->addType('Mudanza');

        $this->expectException(NoDaysToRequestException::class);
        $this->request->execute($this->user(1), $this->request($permit->id, '2027-08-14', '2027-08-15'));
    }

    public function testOverlappingOwnAbsencesAreRejected(): void
    {
        $vacation = $this->types->addType('Vacaciones', DayKind::Natural, 30.0, true);
        $this->request->execute($this->user(1), $this->request($vacation->id, '2027-08-10', '2027-08-20'));

        $this->expectException(OverlappingAbsenceException::class);
        $this->request->execute($this->user(1), $this->request($vacation->id, '2027-08-20', '2027-08-22'));
    }

    public function testVacationBeyondTheProratedEntitlementIsRejected(): void
    {
        $vacation = $this->types->addType('Vacaciones', DayKind::Natural, 30.0, true);
        $newcomer = new User(2, 'Nueva', 'lc.nueva', 'n@example.test', 'h', false, true, Role::Employee, Relationship::Employment, true, 1, LocalDate::fromString('2027-07-01'), null, 40.0, [1, 2, 3, 4, 5], 30.0);
        $this->request->execute($newcomer, $this->request($vacation->id, '2027-08-01', '2027-08-10'));

        $this->expectException(AnnualLimitExceededException::class);
        $this->request->execute($newcomer, $this->request($vacation->id, '2027-09-01', '2027-09-07'));
    }

    public function testShortNoticeAndCoincidencesAreWarningsNotErrors(): void
    {
        $vacation = $this->types->addType('Vacaciones', DayKind::Natural, 30.0, true);
        $this->request->execute($this->user(2), $this->request($vacation->id, '2027-04-05', '2027-04-09'));

        $planned = $this->request->execute($this->user(1), $this->request($vacation->id, '2027-04-07', '2027-04-12'));

        self::assertCount(2, $planned->warnings);
        self::assertStringContainsString('antelación', $planned->warnings[0]);
        self::assertStringContainsString('Persona 2', $planned->warnings[1]);
    }

    public function testBereavementNeedsKinshipAndRespectsItsLimit(): void
    {
        $bereavement = $this->types->addType('Duelo', DayKind::Working, null, false, true);
        try {
            $this->request->execute($this->user(1), $this->request($bereavement->id, '2027-05-03', '2027-05-05'));
            self::fail('Expected KinshipRequiredException');
        } catch (KinshipRequiredException) {
        }
        $ok = $this->request->execute($this->user(1), $this->request($bereavement->id, '2027-05-03', '2027-05-05', '', Kinship::Sibling));
        self::assertSame(3.0, $ok->absence->days);

        $this->expectException(InvalidAbsenceException::class);
        $this->request->execute($this->user(1), $this->request($bereavement->id, '2027-06-01', '2027-06-04', '', Kinship::Sibling));
    }

    public function testTravelRaisesTheLimitForOtherRelatives(): void
    {
        $bereavement = $this->types->addType('Duelo', DayKind::Working, null, false, true);

        $planned = $this->request->execute($this->user(1), $this->request($bereavement->id, '2027-06-01', '2027-06-07', '', Kinship::Grandparent, true));

        self::assertSame(5.0, $planned->absence->days);
    }

    public function testSickLeaveCanStayOpenAndNeedsNoApproval(): void
    {
        $sick = $this->types->addType('Baja médica', DayKind::Natural, null, false, false, true, false);

        $planned = $this->request->execute($this->user(1), $this->request($sick->id, '2027-03-08', null));

        self::assertSame(AbsenceStatus::Approved, $planned->absence->status);
        self::assertNull($planned->absence->range->end);
        self::assertSame([], $this->absences->notifications);
    }

    public function testOtherTypesRequireAnEndDate(): void
    {
        $permit = $this->types->addType('Mudanza');

        $this->expectException(InvalidAbsenceException::class);
        $this->request->execute($this->user(1), $this->request($permit->id, '2027-08-10', null));
    }

    public function testApprovalStoresWhoAndWhenEvenForTheirOwnRequest(): void
    {
        $vacation = $this->types->addType('Vacaciones', DayKind::Natural, 30.0, true);
        $admin = $this->user(9, Role::Admin);
        $planned = $this->request->execute($admin, $this->request($vacation->id, '2027-08-10', '2027-08-12'));

        $approved = (new DecideAbsence($this->absences, $this->absences, $this->clock))->approve($admin, $planned->absence->id, 'ok');

        self::assertSame(AbsenceStatus::Approved, $approved->status);
        self::assertSame(9, $approved->decidedBy);
        self::assertEquals($this->clock->now(), $approved->decidedAt);
        self::assertContains('decided:1', $this->absences->notifications);
    }

    public function testRejectionNeedsANoteAndAnAdmin(): void
    {
        $vacation = $this->types->addType('Vacaciones', DayKind::Natural, 30.0, true);
        $planned = $this->request->execute($this->user(1), $this->request($vacation->id, '2027-08-10', '2027-08-12'));
        $decide = new DecideAbsence($this->absences, $this->absences, $this->clock);
        try {
            $decide->reject($this->user(1), $planned->absence->id, 'no');
            self::fail('Expected NotAuthorizedException');
        } catch (NotAuthorizedException) {
        }
        $this->expectException(InvalidAbsenceException::class);
        $decide->reject($this->user(9, Role::Admin), $planned->absence->id, ' ');
    }

    public function testAResolvedRequestCannotBeDecidedAgain(): void
    {
        $vacation = $this->types->addType('Vacaciones', DayKind::Natural, 30.0, true);
        $planned = $this->request->execute($this->user(1), $this->request($vacation->id, '2027-08-10', '2027-08-12'));
        $decide = new DecideAbsence($this->absences, $this->absences, $this->clock);
        $decide->approve($this->user(9, Role::Admin), $planned->absence->id, '');

        $this->expectException(InvalidAbsenceStateException::class);
        $decide->reject($this->user(9, Role::Admin), $planned->absence->id, 'cambio de idea');
    }

    public function testPendingRequestsAreCancelledAtOnceButApprovedOnesNeedAnAdmin(): void
    {
        $vacation = $this->types->addType('Vacaciones', DayKind::Natural, 30.0, true);
        $person = $this->user(1);
        $cancel = new CancelAbsence($this->absences, $this->absences, $this->clock);
        $first = $this->request->execute($person, $this->request($vacation->id, '2027-08-10', '2027-08-12'));
        self::assertSame(AbsenceStatus::Cancelled, $cancel->execute($person, $first->absence->id)->status);

        $second = $this->request->execute($person, $this->request($vacation->id, '2027-09-10', '2027-09-12'));
        $admin = $this->user(9, Role::Admin);
        (new DecideAbsence($this->absences, $this->absences, $this->clock))->approve($admin, $second->absence->id, '');
        $asked = $cancel->execute($person, $second->absence->id);
        self::assertSame(AbsenceStatus::Approved, $asked->status);
        self::assertTrue($asked->hasCancellationRequest());

        $resolved = (new ResolveAbsenceCancellation($this->absences, $this->absences, $this->clock))->execute($admin, $second->absence->id, true, '');
        self::assertSame(AbsenceStatus::Cancelled, $resolved->status);
    }

    public function testOnlyTheOwnerCanCancel(): void
    {
        $vacation = $this->types->addType('Vacaciones', DayKind::Natural, 30.0, true);
        $planned = $this->request->execute($this->user(1), $this->request($vacation->id, '2027-08-10', '2027-08-12'));

        $this->expectException(NotAuthorizedException::class);
        (new CancelAbsence($this->absences, $this->absences, $this->clock))->execute($this->user(2), $planned->absence->id);
    }

    public function testBalanceCountsApprovedAndPendingVacation(): void
    {
        $vacation = $this->types->addType('Vacaciones', DayKind::Natural, 30.0, true);
        $person = $this->user(1);
        $approved = $this->request->execute($person, $this->request($vacation->id, '2027-08-10', '2027-08-19'));
        (new DecideAbsence($this->absences, $this->absences, $this->clock))->approve($this->user(9, Role::Admin), $approved->absence->id, '');
        $this->request->execute($person, $this->request($vacation->id, '2027-09-01', '2027-09-05'));

        $balance = (new GetVacationBalance($this->types, $this->absences))->execute($person, 2027);

        self::assertSame(30.0, $balance->entitlement);
        self::assertSame(10.0, $balance->approved);
        self::assertSame(5.0, $balance->pending);
        self::assertSame(15.0, $balance->available());
    }
}
