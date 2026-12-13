<?php

declare(strict_types=1);

namespace LaCochera\Tests\Unit;

use LaCochera\Absences\Domain\BereavementRules;
use LaCochera\Absences\Domain\DateRange;
use LaCochera\Absences\Domain\Exception\InvalidAbsenceException;
use LaCochera\Absences\Domain\Kinship;
use LaCochera\Absences\Domain\VacationNoticePolicy;
use LaCochera\Shared\Domain\LocalDate;
use PHPUnit\Framework\TestCase;

final class AbsenceRulesTest extends TestCase
{
    private function range(string $start, ?string $end): DateRange
    {
        return new DateRange(LocalDate::fromString($start), $end === null ? null : LocalDate::fromString($end));
    }

    public function testRangesOverlapWhenTheySharePartOfADay(): void
    {
        self::assertTrue($this->range('2027-08-10', '2027-08-20')->overlaps($this->range('2027-08-20', '2027-08-25')));
        self::assertFalse($this->range('2027-08-10', '2027-08-19')->overlaps($this->range('2027-08-20', '2027-08-25')));
    }

    public function testOpenEndedRangesOverlapEverythingAfterTheirStart(): void
    {
        $open = $this->range('2027-08-10', null);

        self::assertTrue($open->overlaps($this->range('2028-01-01', '2028-01-02')));
        self::assertFalse($open->overlaps($this->range('2027-08-01', '2027-08-09')));
    }

    public function testRangeEndingBeforeItStartsIsRejected(): void
    {
        $this->expectException(InvalidAbsenceException::class);
        $this->range('2027-08-10', '2027-08-09');
    }

    public function testBereavementDaysDependOnKinshipAndTravel(): void
    {
        self::assertSame(10, BereavementRules::maxWorkingDays(Kinship::Spouse, false));
        self::assertSame(10, BereavementRules::maxWorkingDays(Kinship::Parent, true));
        self::assertSame(3, BereavementRules::maxWorkingDays(Kinship::Sibling, false));
        self::assertSame(5, BereavementRules::maxWorkingDays(Kinship::Grandparent, true));
    }

    public function testVacationNoticeIsShortWhenUnderTwoMonths(): void
    {
        $today = LocalDate::fromString('2027-03-10');

        self::assertTrue(VacationNoticePolicy::isShortNotice(LocalDate::fromString('2027-05-09'), $today));
        self::assertFalse(VacationNoticePolicy::isShortNotice(LocalDate::fromString('2027-05-10'), $today));
    }
}
