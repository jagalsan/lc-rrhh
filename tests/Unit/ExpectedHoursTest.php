<?php

declare(strict_types=1);

namespace LaCochera\Tests\Unit;

use LaCochera\Identity\Domain\WorkSchedule;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\TimeTracking\Domain\ExpectedHours;
use PHPUnit\Framework\TestCase;

final class ExpectedHoursTest extends TestCase
{
    private function schedule(?string $start = null, ?string $end = null): WorkSchedule
    {
        return new WorkSchedule(40.0, [1, 2, 3, 4, 5], $start === null ? null : LocalDate::fromString($start), $end === null ? null : LocalDate::fromString($end));
    }

    public function testFullWeekIsTheAgreedWeeklyHours(): void
    {
        $minutes = ExpectedHours::minutes($this->schedule(), LocalDate::fromString('2027-03-01'), LocalDate::fromString('2027-03-07'), []);

        self::assertSame(40 * 60, $minutes);
    }

    public function testHolidaysAndHalfDayAbsencesReduceTheExpectedTime(): void
    {
        $daysOff = ['2027-03-01' => 1.0, '2027-03-02' => 0.5];

        $minutes = ExpectedHours::minutes($this->schedule(), LocalDate::fromString('2027-03-01'), LocalDate::fromString('2027-03-07'), $daysOff);

        self::assertSame(40 * 60 - 8 * 60 - 4 * 60, $minutes);
    }

    public function testNothingIsExpectedBeforeTheStartDateOrAfterTheEndDate(): void
    {
        $schedule = $this->schedule('2027-03-03', '2027-03-04');

        self::assertSame(16 * 60, ExpectedHours::minutes($schedule, LocalDate::fromString('2027-03-01'), LocalDate::fromString('2027-03-07'), []));
    }

    public function testPartTimeWeekIsSpreadOverItsWorkdays(): void
    {
        $schedule = new WorkSchedule(20.0, [1, 3], null, null);

        self::assertSame(10 * 60, ExpectedHours::forDay($schedule, LocalDate::fromString('2027-03-01'), []));
        self::assertSame(0, ExpectedHours::forDay($schedule, LocalDate::fromString('2027-03-02'), []));
    }
}
