<?php

declare(strict_types=1);

namespace LaCochera\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use LaCochera\Identity\Domain\WorkSchedule;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\TimeTracking\Domain\EntryMode;
use LaCochera\TimeTracking\Domain\Incident;
use LaCochera\TimeTracking\Domain\IncidentDetector;
use LaCochera\TimeTracking\Domain\IncidentType;
use LaCochera\TimeTracking\Domain\TimeEntry;
use PHPUnit\Framework\TestCase;

final class IncidentDetectorTest extends TestCase
{
    private function at(string $dateTime): DateTimeImmutable
    {
        return new DateTimeImmutable($dateTime, new DateTimeZone('Europe/Madrid'));
    }

    private function closed(string $day, string $from, string $to, ?string $endDay = null): TimeEntry
    {
        return TimeEntry::clockIn(1, $this->at("{$day} {$from}"), EntryMode::Office)->clockOut($this->at(($endDay ?? $day) . " {$to}"));
    }

    /**
     * @param list<TimeEntry>      $entries
     * @param array<string, float> $daysOff
     *
     * @return list<IncidentType>
     */
    private function types(array $entries, array $daysOff = [], string $now = '2027-03-10 12:00'): array
    {
        $schedule = new WorkSchedule(40.0, [1, 2, 3, 4, 5], null, null);
        $incidents = IncidentDetector::detect(1, $entries, $schedule, $daysOff, LocalDate::fromString('2027-03-01'), LocalDate::fromString('2027-03-05'), $this->at($now));

        return array_map(static fn (Incident $i): IncidentType => $i->type, $incidents);
    }

    public function testWorkdaysWithoutEntryOrAbsenceAreFlagged(): void
    {
        $entries = [
            $this->closed('2027-03-01', '09:00', '17:00'),
            $this->closed('2027-03-02', '09:00', '17:00'),
            $this->closed('2027-03-03', '09:00', '17:00'),
        ];

        $types = $this->types($entries, ['2027-03-04' => 1.0]);

        self::assertSame([IncidentType::MissingEntry], $types);
    }

    public function testTodayIsNeverFlaggedAsMissing(): void
    {
        $schedule = new WorkSchedule(40.0, [1, 2, 3, 4, 5], null, null);

        $incidents = IncidentDetector::detect(1, [], $schedule, [], LocalDate::fromString('2027-03-01'), LocalDate::fromString('2027-03-01'), $this->at('2027-03-01 08:00'));

        self::assertSame([], $incidents);
    }

    public function testOpenEntryBeyondSixteenHoursIsFlagged(): void
    {
        $open = TimeEntry::clockIn(1, $this->at('2027-03-01 09:00'), EntryMode::Office);

        self::assertContains(IncidentType::OpenTooLong, $this->types([$open], [], '2027-03-02 01:01'));
        self::assertNotContains(IncidentType::OpenTooLong, $this->types([$open], [], '2027-03-01 20:00'));
    }

    public function testDaysOverNineHoursAreFlagged(): void
    {
        $types = $this->types([$this->closed('2027-03-01', '08:00', '17:30')]);

        self::assertContains(IncidentType::LongDay, $types);
    }

    public function testExactlyNineHoursIsAcceptable(): void
    {
        self::assertNotContains(IncidentType::LongDay, $this->types([$this->closed('2027-03-01', '08:00', '17:00')]));
    }

    public function testRestShorterThanTwelveHoursBetweenWorkdaysIsFlagged(): void
    {
        $entries = [
            $this->closed('2027-03-01', '15:00', '23:30'),
            $this->closed('2027-03-02', '09:00', '17:00'),
        ];

        self::assertContains(IncidentType::ShortRest, $this->types($entries));
    }

    public function testRestOfExactlyTwelveHoursIsAcceptable(): void
    {
        $entries = [
            $this->closed('2027-03-01', '12:00', '21:00'),
            $this->closed('2027-03-02', '09:00', '17:00'),
        ];

        self::assertNotContains(IncidentType::ShortRest, $this->types($entries));
    }
}
