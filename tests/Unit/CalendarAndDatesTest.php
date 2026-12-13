<?php

declare(strict_types=1);

namespace LaCochera\Tests\Unit;

use DateTimeImmutable;
use LaCochera\Absences\Domain\Absence;
use LaCochera\Absences\Domain\AbsenceStatus;
use LaCochera\Absences\Domain\DateRange;
use LaCochera\Calendar\Domain\AbsenceVisibility;
use LaCochera\Calendar\Domain\CalendarEntry;
use LaCochera\Shared\Domain\InvalidDateException;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Domain\Period;
use PHPUnit\Framework\TestCase;

final class CalendarAndDatesTest extends TestCase
{
    private function entry(bool $hidden, int $ownerId = 1): CalendarEntry
    {
        return new CalendarEntry(7, $ownerId, 'Chenoa', 3, 'Baja médica', '#982000', $hidden, AbsenceStatus::Approved, LocalDate::fromString('2027-03-01'), null, false, false, 'Operación');
    }

    public function testPeersSeeSensitiveTypesAsAbsentWithoutReasonOrColor(): void
    {
        $event = AbsenceVisibility::forViewer($this->entry(true), 2, false);

        self::assertSame('Chenoa · Ausente', $event->title);
        self::assertNull($event->typeId);
        self::assertSame('', $event->detail);
        self::assertSame(AbsenceVisibility::MASKED_COLOR, $event->color);
    }

    public function testAdminsAndOwnersSeeTheRealTypeAndReason(): void
    {
        foreach ([[9, true], [1, false]] as [$viewerId, $isAdmin]) {
            $event = AbsenceVisibility::forViewer($this->entry(true), $viewerId, $isAdmin);

            self::assertSame('Chenoa · Baja médica', $event->title);
            self::assertSame('Operación', $event->detail);
        }
    }

    public function testNonSensitiveTypesAreVisibleToEveryone(): void
    {
        $event = AbsenceVisibility::forViewer($this->entry(false), 2, false);

        self::assertSame('Chenoa · Baja médica', $event->title);
        self::assertSame(3, $event->typeId);
        self::assertSame('', $event->detail);
    }

    public function testFractionOffReflectsHalfDaysAtTheEdges(): void
    {
        $absence = new Absence(1, 1, 1, new DateRange(LocalDate::fromString('2027-03-01'), LocalDate::fromString('2027-03-03')), true, true, 2.0, AbsenceStatus::Approved, '', null, new DateTimeImmutable('2027-01-01'), 1);

        self::assertSame(0.5, $absence->fractionOffOn(LocalDate::fromString('2027-03-01')));
        self::assertSame(1.0, $absence->fractionOffOn(LocalDate::fromString('2027-03-02')));
        self::assertSame(0.5, $absence->fractionOffOn(LocalDate::fromString('2027-03-03')));
        self::assertSame(0.0, $absence->fractionOffOn(LocalDate::fromString('2027-03-04')));
    }

    public function testLocalDateArithmetic(): void
    {
        $date = LocalDate::fromString('2027-03-10');

        self::assertSame('10/03/2027', $date->display());
        self::assertSame(3, $date->isoWeekday());
        self::assertSame('2027-03-08', $date->startOfWeek()->toString());
        self::assertSame('2027-03-14', $date->endOfWeek()->toString());
        self::assertSame('2027-03-31', $date->endOfMonth()->toString());
        self::assertSame(5, $date->daysUntil($date->addDays(5)));
        self::assertCount(3, $date->through($date->addDays(2)));
        self::assertSame('2027-05-10', $date->addMonths(2)->toString());
        self::assertTrue(LocalDate::fromString('2027-03-13')->isWeekend());
    }

    public function testInvalidDatesAreRejected(): void
    {
        $this->expectException(InvalidDateException::class);
        LocalDate::fromString('2027-02-30');
    }

    public function testPeriodsStepAndLabel(): void
    {
        $week = Period::containing(Period::WEEK, LocalDate::fromString('2027-03-10'));
        $month = Period::containing(Period::MONTH, LocalDate::fromString('2027-03-10'));

        self::assertSame('08/03/2027 – 14/03/2027', $week->label());
        self::assertSame('2027-03-01', $week->previous()->from->toString());
        self::assertSame('marzo 2027', $month->label());
        self::assertSame('2027-04-01', $month->next()->from->toString());
        self::assertSame('2027-03-01', Period::containing(Period::DAY, LocalDate::fromString('2027-03-01'))->from->toString());
    }
}
