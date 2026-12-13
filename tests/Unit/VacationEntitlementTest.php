<?php

declare(strict_types=1);

namespace LaCochera\Tests\Unit;

use LaCochera\Absences\Domain\VacationBalance;
use LaCochera\Absences\Domain\VacationEntitlement;
use LaCochera\Shared\Domain\LocalDate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class VacationEntitlementTest extends TestCase
{
    /** @return array<string, array{string|null, string|null, float}> hand-calculated at 2.5 days per month */
    public static function cases(): array
    {
        return [
            'whole year' => [null, null, 30.0],
            'joined 1 July: 6 months' => ['2027-07-01', null, 15.0],
            'joined 15 March: 17/31 + 9 months = 9.548 -> 23.87 -> 24' => ['2027-03-15', null, 24.0],
            'left 30 June: 6 months' => [null, '2027-06-30', 15.0],
            'only February: 1 month' => ['2027-02-01', '2027-02-28', 2.5],
            'left 15 September: 8.5 months -> 21.25 -> 21.5' => ['2020-01-01', '2027-09-15', 21.5],
            'joins next year' => ['2028-01-01', null, 0.0],
            'left last year' => [null, '2026-12-31', 0.0],
        ];
    }

    #[DataProvider('cases')]
    public function testProratesBy2Point5DaysPerMonthWorked(?string $start, ?string $end, float $expected): void
    {
        $days = VacationEntitlement::forYear(30.0, $start === null ? null : LocalDate::fromString($start), $end === null ? null : LocalDate::fromString($end), 2027);

        self::assertSame($expected, $days);
    }

    public function testAnotherAnnualAllowanceScalesProportionally(): void
    {
        self::assertSame(11.0, VacationEntitlement::forYear(22.0, LocalDate::fromString('2027-07-01'), null, 2027));
    }

    public function testBalanceSubtractsApprovedAndPendingDays(): void
    {
        $balance = new VacationBalance(2027, 30.0, 12.5, 4.0);

        self::assertSame(13.5, $balance->available());
    }
}
