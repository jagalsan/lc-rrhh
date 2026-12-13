<?php

declare(strict_types=1);

namespace LaCochera\Tests\Unit;

use LaCochera\Absences\Domain\DateRange;
use LaCochera\Absences\Domain\DayCounter;
use LaCochera\Absences\Domain\DayKind;
use LaCochera\Absences\Domain\Exception\InvalidAbsenceException;
use LaCochera\Shared\Domain\LocalDate;
use PHPUnit\Framework\TestCase;

final class DayCounterTest extends TestCase
{
    private function range(string $start, string $end): DateRange
    {
        return new DateRange(LocalDate::fromString($start), LocalDate::fromString($end));
    }

    public function testNaturalDaysIncludeWeekendsAndHolidays(): void
    {
        self::assertSame(11.0, DayCounter::count($this->range('2027-08-10', '2027-08-20'), DayKind::Natural, false, false, [LocalDate::fromString('2027-08-16')]));
    }

    public function testWorkingDaysSkipWeekendsAndHolidays(): void
    {
        $holidays = [LocalDate::fromString('2027-08-16')];

        self::assertSame(8.0, DayCounter::count($this->range('2027-08-10', '2027-08-20'), DayKind::Working, false, false, $holidays));
    }

    public function testHalfDaysAtTheEdgesCountHalf(): void
    {
        self::assertSame(7.0, DayCounter::count($this->range('2027-08-10', '2027-08-20'), DayKind::Working, true, true, [LocalDate::fromString('2027-08-16')]));
    }

    public function testHalfDayOnANonWorkingEdgeIsIgnored(): void
    {
        self::assertSame(1.0, DayCounter::count($this->range('2027-08-13', '2027-08-16'), DayKind::Working, false, true, [LocalDate::fromString('2027-08-16')]));
    }

    public function testASingleHalfDayCountsHalf(): void
    {
        self::assertSame(0.5, DayCounter::count($this->range('2027-08-10', '2027-08-10'), DayKind::Working, false, true, []));
    }

    public function testAWeekendOnlyRangeOfWorkingDaysIsZero(): void
    {
        self::assertSame(0.0, DayCounter::count($this->range('2027-08-14', '2027-08-15'), DayKind::Working, false, false, []));
    }

    public function testOpenEndedRangesCannotBeCounted(): void
    {
        $this->expectException(InvalidAbsenceException::class);
        DayCounter::count(new DateRange(LocalDate::fromString('2027-08-10'), null), DayKind::Natural, false, false, []);
    }
}
