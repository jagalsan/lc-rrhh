<?php

declare(strict_types=1);

namespace LaCochera\Tests\Integration;

use DateTimeImmutable;
use LaCochera\Absences\Domain\Absence;
use LaCochera\Absences\Domain\AbsenceStatus;
use LaCochera\Absences\Domain\DateRange;
use LaCochera\Absences\Domain\HolidayScope;
use LaCochera\Absences\Infrastructure\PdoAbsenceRepository;
use LaCochera\Absences\Infrastructure\PdoAbsenceTypeRepository;
use LaCochera\Absences\Infrastructure\PdoHolidayRepository;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Tests\Support\DatabaseTestCase;

final class AbsenceRepositoriesTest extends DatabaseTestCase
{
    private function userId(string $username): int
    {
        $this->pdo->prepare("INSERT INTO users (name, username, email, created_at) VALUES (?, ?, ?, '2027-01-01 00:00:00')")
            ->execute([$username, $username, $username . '@example.test']);

        return (int) $this->pdo->lastInsertId();
    }

    private function absence(int $userId, int $typeId, string $start, ?string $end, float $days, AbsenceStatus $status): Absence
    {
        return new Absence(
            0,
            $userId,
            $typeId,
            new DateRange(LocalDate::fromString($start), $end === null ? null : LocalDate::fromString($end)),
            false,
            false,
            $days,
            $status,
            'motivo',
            null,
            new DateTimeImmutable('2027-03-10 09:00:00'),
            $userId,
        );
    }

    private function vacationTypeId(): int
    {
        foreach ((new PdoAbsenceTypeRepository($this->pdo))->all() as $type) {
            if ($type->countsAsVacation) {
                return $type->id;
            }
        }
        self::fail('Seed has no vacation type');
    }

    public function testSeedProvidesConfigurableTypes(): void
    {
        $types = (new PdoAbsenceTypeRepository($this->pdo))->all();
        $byName = [];
        foreach ($types as $type) {
            $byName[$type->name] = $type;
        }

        self::assertCount(12, $types);
        self::assertSame(30.0, $byName['Vacaciones']->annualLimitDays);
        self::assertTrue($byName['Baja médica']->hiddenFromPeers);
        self::assertTrue($byName['Baja médica']->openEnded);
        self::assertTrue($byName['Duelo por otro familiar']->requiresKinship);
    }

    public function testOverlapDetectionIgnoresCancelledAndRespectsOpenEnds(): void
    {
        $userId = $this->userId('lc.a');
        $typeId = $this->vacationTypeId();
        $repository = new PdoAbsenceRepository($this->pdo);
        $repository->add($this->absence($userId, $typeId, '2027-08-10', '2027-08-20', 11, AbsenceStatus::Approved));
        $repository->add($this->absence($userId, $typeId, '2027-09-01', '2027-09-05', 5, AbsenceStatus::Cancelled));
        $repository->add($this->absence($userId, $typeId, '2027-11-01', null, 0, AbsenceStatus::Approved));

        $range = static fn (string $a, ?string $b): DateRange => new DateRange(LocalDate::fromString($a), $b === null ? null : LocalDate::fromString($b));
        self::assertTrue($repository->activeOverlapping($userId, $range('2027-08-20', '2027-08-25')));
        self::assertFalse($repository->activeOverlapping($userId, $range('2027-09-01', '2027-09-05')));
        self::assertTrue($repository->activeOverlapping($userId, $range('2030-01-01', '2030-01-02')));
        self::assertFalse($repository->activeOverlapping($userId + 1, $range('2027-08-10', '2027-08-20')));
    }

    public function testDaysAreSummedPerYearAndStatus(): void
    {
        $userId = $this->userId('lc.a');
        $typeId = $this->vacationTypeId();
        $repository = new PdoAbsenceRepository($this->pdo);
        $repository->add($this->absence($userId, $typeId, '2027-08-10', '2027-08-19', 10, AbsenceStatus::Approved));
        $repository->add($this->absence($userId, $typeId, '2027-12-27', '2028-01-02', 7.5, AbsenceStatus::Approved));
        $repository->add($this->absence($userId, $typeId, '2027-09-01', '2027-09-03', 3, AbsenceStatus::Pending));

        self::assertSame(17.5, $repository->daysInYear($userId, $typeId, 2027, AbsenceStatus::Approved));
        self::assertSame(3.0, $repository->daysInYear($userId, $typeId, 2027, AbsenceStatus::Pending));
        self::assertSame(0.0, $repository->daysInYear($userId, $typeId, 2028, AbsenceStatus::Approved));
    }

    public function testQueriesJoinUsersAndTypesAndRoundTripDecisions(): void
    {
        $userId = $this->userId('lc.a');
        $other = $this->userId('lc.b');
        $typeId = $this->vacationTypeId();
        $repository = new PdoAbsenceRepository($this->pdo);
        $saved = $repository->add($this->absence($userId, $typeId, '2027-08-10', '2027-08-19', 10, AbsenceStatus::Pending));

        $waiting = $repository->awaitingDecision();
        self::assertCount(1, $waiting);
        self::assertSame('lc.a', $waiting[0]->userName);
        self::assertSame('Vacaciones', $waiting[0]->type->name);

        $repository->save($saved->approve($other, new DateTimeImmutable('2027-03-11 10:00:00'), 'ok'));
        $loaded = $repository->get($saved->id);
        self::assertSame(AbsenceStatus::Approved, $loaded->status);
        self::assertSame($other, $loaded->decidedBy);
        self::assertSame([], $repository->awaitingDecision());
        self::assertCount(1, $repository->overlappingOthers($other, new DateRange(LocalDate::fromString('2027-08-15'), LocalDate::fromString('2027-08-16'))));
        self::assertCount(1, $repository->approvedForUsers([$userId], LocalDate::fromString('2027-08-01'), LocalDate::fromString('2027-08-31')));
        self::assertCount(0, $repository->approvedForUsers([$userId], LocalDate::fromString('2027-09-01'), LocalDate::fromString('2027-09-30')));
    }

    public function testHolidaysCanBeAddedAndRemovedAndFeedTheCalendar(): void
    {
        $holidays = new PdoHolidayRepository($this->pdo);

        self::assertCount(14, $holidays->forYear(2027));
        self::assertCount(2, $holidays->datesBetween(LocalDate::fromString('2027-03-24'), LocalDate::fromString('2027-03-27')));

        $holidays->add(LocalDate::fromString('2027-06-24'), 'San Juan', HolidayScope::Local);
        self::assertCount(15, $holidays->forYear(2027));
        $added = array_values(array_filter($holidays->forYear(2027), static fn ($h): bool => $h->name === 'San Juan'));
        $holidays->remove($added[0]->id);
        self::assertCount(14, $holidays->forYear(2027));
    }
}
