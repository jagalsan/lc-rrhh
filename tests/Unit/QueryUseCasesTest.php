<?php

declare(strict_types=1);

namespace LaCochera\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use LaCochera\Absences\Application\AbsencePlanner;
use LaCochera\Absences\Application\AbsenceRequest;
use LaCochera\Absences\Application\BuildAnnualAbsenceReport;
use LaCochera\Absences\Application\CloseOpenAbsence;
use LaCochera\Absences\Application\ListAbsences;
use LaCochera\Absences\Application\ManageAbsenceTypes;
use LaCochera\Absences\Application\RecordAbsenceForUser;
use LaCochera\Absences\Domain\AbsenceStatus;
use LaCochera\Absences\Domain\DayKind;
use LaCochera\Absences\Domain\Exception\InvalidAbsenceException;
use LaCochera\Calendar\Application\GetTeamCalendar;
use LaCochera\Calendar\Domain\CalendarEntry;
use LaCochera\Calendar\Domain\CalendarQueries;
use LaCochera\Identity\Domain\Role;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Domain\NotAuthorizedException;
use LaCochera\Tests\Support\FixedClock;
use LaCochera\Tests\Support\FixedHolidays;
use LaCochera\Tests\Support\InMemoryAbsences;
use LaCochera\Tests\Support\InMemoryAbsenceTypes;
use LaCochera\Tests\Support\InMemoryCorrections;
use LaCochera\Tests\Support\InMemoryTimeQueries;
use LaCochera\Tests\Support\InMemoryTimeTracking;
use LaCochera\Tests\Support\InMemoryUserDirectory;
use LaCochera\TimeTracking\Application\GetClockStatus;
use LaCochera\TimeTracking\Application\GetTimeSummary;
use LaCochera\TimeTracking\Application\ListTimeIncidents;
use LaCochera\TimeTracking\Application\ReviewTimeEntries;
use LaCochera\TimeTracking\Domain\EntryMode;
use LaCochera\TimeTracking\Domain\IncidentType;
use LaCochera\TimeTracking\Domain\TimeEntry;
use PHPUnit\Framework\TestCase;

final class QueryUseCasesTest extends TestCase
{
    private InMemoryUserDirectory $users;
    private FixedClock $clock;

    protected function setUp(): void
    {
        $this->users = new InMemoryUserDirectory();
        $this->users->add(1, 'Alberto', Role::Admin, false);
        $this->users->add(2, 'Chenoa');
        $this->clock = new FixedClock(new DateTimeImmutable('2027-03-10 12:00:00', new DateTimeZone('Europe/Madrid')));
    }

    private function at(string $dateTime): DateTimeImmutable
    {
        return new DateTimeImmutable($dateTime, new DateTimeZone('Europe/Madrid'));
    }

    public function testSummaryOfOwnTimeAndAdminAccessToOthers(): void
    {
        $entry = TimeEntry::clockIn(2, $this->at('2027-03-09 09:00'), EntryMode::Office)->clockOut($this->at('2027-03-09 17:00'));
        $queries = new InMemoryTimeQueries([$entry->withId(1)], [2 => ['2027-03-08' => 1.0]]);
        $summary = new GetTimeSummary($this->users, $queries, $queries, $this->clock);
        $from = LocalDate::fromString('2027-03-08');
        $to = LocalDate::fromString('2027-03-12');

        $own = $summary->execute($this->users->get(2), 2, $from, $to);
        self::assertSame(8 * 60, $own->workedMinutes());
        self::assertSame(32 * 60, $own->expectedMinutes());
        self::assertSame(8 * 60, $summary->execute($this->users->get(1), 2, $from, $to)->workedMinutes());
        $this->expectException(NotAuthorizedException::class);
        $summary->execute($this->users->get(2), 1, $from, $to);
    }

    public function testPeopleWithoutTimeTrackingHaveNoExpectedHours(): void
    {
        $queries = new InMemoryTimeQueries();
        $summary = new GetTimeSummary($this->users, $queries, $queries, $this->clock);

        $result = $summary->execute($this->users->get(1), 1, LocalDate::fromString('2027-03-08'), LocalDate::fromString('2027-03-12'));

        self::assertSame(40 * 60, $result->expectedMinutes());
        self::assertSame(0, $result->workedMinutes());
    }

    public function testIncidentsOnlyCoverPeopleWhoTrackTime(): void
    {
        $queries = new InMemoryTimeQueries();
        $list = new ListTimeIncidents($this->users, $queries, $queries, $this->clock);

        $incidents = $list->execute($this->users->get(1), LocalDate::fromString('2027-03-08'), LocalDate::fromString('2027-03-09'));

        self::assertCount(2, $incidents);
        self::assertSame(2, $incidents[0]->userId);
        self::assertSame(IncidentType::MissingEntry, $incidents[0]->type);
        $this->expectException(NotAuthorizedException::class);
        $list->execute($this->users->get(2), LocalDate::fromString('2027-03-08'), LocalDate::fromString('2027-03-09'));
    }

    public function testClockStatusFlagsEntriesOpenForTooLong(): void
    {
        $store = new InMemoryTimeTracking();
        $status = new GetClockStatus($store, $this->clock);
        self::assertNull($status->execute(2)->openEntry);

        $store->add(TimeEntry::clockIn(2, $this->at('2027-03-09 08:00'), EntryMode::Remote));
        self::assertTrue($status->execute(2)->openTooLong);
    }

    public function testReviewingEntriesRespectsOwnership(): void
    {
        $store = new InMemoryTimeTracking();
        $queries = new InMemoryTimeQueries();
        $entry = $store->add(TimeEntry::manual(2, $this->at('2027-03-09 09:00'), $this->at('2027-03-09 17:00'), 0, EntryMode::Office, 'x'));
        $queries->entries[] = $entry;
        $review = new ReviewTimeEntries($store, $queries, $store, $this->users, new InMemoryCorrections());

        self::assertCount(1, $review->pending($this->users->get(1)));
        self::assertSame(1, $review->ownRecord($this->users->get(2), 1)['total']);
        self::assertSame($entry->id, $review->history($this->users->get(2), $entry->id)['entry']->id);
        $this->users->add(3, 'Otra');
        $this->expectException(NotAuthorizedException::class);
        $review->history($this->users->get(3), $entry->id);
    }

    public function testAdminFlowsForAbsences(): void
    {
        $types = new InMemoryAbsenceTypes();
        $vacation = $types->addType('Vacaciones', DayKind::Natural, 30.0, true);
        $sick = $types->addType('Baja médica', DayKind::Natural, null, false, false, true, false);
        $absences = new InMemoryAbsences($types);
        $planner = new AbsencePlanner($types, $absences, $absences, new FixedHolidays(), $this->clock);
        $admin = $this->users->get(1);

        $record = new RecordAbsenceForUser($this->users, $planner, $absences, $absences);
        $planned = $record->execute($admin, 2, new AbsenceRequest($sick->id, LocalDate::fromString('2027-03-08'), null, false, false, 'Reposo'));
        self::assertSame(AbsenceStatus::Approved, $planned->absence->status);
        self::assertSame(1, $planned->absence->decidedBy);
        self::assertContains('decided:1', $absences->notifications);

        $closed = (new CloseOpenAbsence($absences, $types, new FixedHolidays()))->execute($admin, $planned->absence->id, LocalDate::fromString('2027-03-12'));
        self::assertSame(5.0, $closed->days);

        $record->execute($admin, 2, new AbsenceRequest($vacation->id, LocalDate::fromString('2027-08-02'), LocalDate::fromString('2027-08-06'), false, false, ''));
        $rows = (new BuildAnnualAbsenceReport($this->users, $absences))->execute($admin, 2027);
        self::assertSame('Chenoa', $rows[1]->personName);
        self::assertSame(5.0, $rows[1]->vacationApproved);
        self::assertSame(25.0, $rows[1]->vacationAvailable());
        self::assertSame(['Baja médica' => 5.0, 'Vacaciones' => 5.0], $rows[1]->daysByType);

        $list = new ListAbsences($absences, $types);
        self::assertCount(2, $list->requestableTypes());
        self::assertCount(2, $list->mine($this->users->get(2), 2027));
        self::assertSame([], $list->awaitingDecision($admin));
    }

    public function testClosingAnAlreadyClosedAbsenceFails(): void
    {
        $types = new InMemoryAbsenceTypes();
        $vacation = $types->addType('Vacaciones', DayKind::Natural, 30.0, true);
        $absences = new InMemoryAbsences($types);
        $planner = new AbsencePlanner($types, $absences, $absences, new FixedHolidays(), $this->clock);
        $planned = (new RecordAbsenceForUser($this->users, $planner, $absences, $absences))
            ->execute($this->users->get(1), 2, new AbsenceRequest($vacation->id, LocalDate::fromString('2027-08-02'), LocalDate::fromString('2027-08-06'), false, false, ''));

        $this->expectException(InvalidAbsenceException::class);
        (new CloseOpenAbsence($absences, $types, new FixedHolidays()))->execute($this->users->get(1), $planned->absence->id, LocalDate::fromString('2027-08-09'));
    }

    public function testTypeManagementValidatesAndRequiresAnAdmin(): void
    {
        $types = new InMemoryAbsenceTypes();
        $manage = new ManageAbsenceTypes($types);
        $type = $types->addType('Examen');
        $broken = new \LaCochera\Absences\Domain\AbsenceType($type->id, 'Examen', 'rojo', DayKind::Working, true, false, true, null, null, '', false, false, false, false, true, 1);

        try {
            $manage->save($this->users->get(1), $broken);
            self::fail('Expected InvalidAbsenceException');
        } catch (InvalidAbsenceException) {
        }
        $manage->save($this->users->get(1), $type);
        self::assertCount(1, $manage->list($this->users->get(1)));
        $this->expectException(NotAuthorizedException::class);
        $manage->list($this->users->get(2));
    }

    public function testTeamCalendarAppliesPrivacyAndTypeFilters(): void
    {
        $queries = new class () implements CalendarQueries {
            public function absencesBetween(LocalDate $from, LocalDate $to, ?int $userId): array
            {
                $entry = static fn (int $id, int $typeId, string $type, bool $hidden): CalendarEntry => new CalendarEntry($id, 2, 'Chenoa', $typeId, $type, '#111111', $hidden, AbsenceStatus::Approved, LocalDate::fromString('2027-03-01'), LocalDate::fromString('2027-03-02'), false, false, 'privado');

                return [$entry(1, 1, 'Vacaciones', false), $entry(2, 2, 'Baja médica', true)];
            }
        };
        $holidays = new class () implements \LaCochera\Absences\Domain\HolidayRepository {
            public function forYear(int $year): array
            {
                return [];
            }

            public function between(LocalDate $from, LocalDate $to): array
            {
                return [];
            }

            public function add(LocalDate $date, string $name, \LaCochera\Absences\Domain\HolidayScope $scope): void
            {
            }

            public function remove(int $id): void
            {
            }
        };
        $calendar = new GetTeamCalendar($queries, $holidays);
        $from = LocalDate::fromString('2027-03-01');
        $to = LocalDate::fromString('2027-03-31');

        $asPeer = $calendar->execute($this->users->add(3, 'Otra'), $from, $to, null, null)['events'];
        self::assertSame('Chenoa · Ausente', $asPeer[1]->title);
        self::assertCount(0, $calendar->execute($this->users->get(3), $from, $to, null, 2)['events']);
        self::assertCount(1, $calendar->execute($this->users->get(1), $from, $to, null, 2)['events']);
    }
}
