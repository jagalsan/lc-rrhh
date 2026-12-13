<?php

declare(strict_types=1);

namespace LaCochera\Tests\Unit;

use DateTimeImmutable;
use DateTimeZone;
use LaCochera\Identity\Domain\Relationship;
use LaCochera\Identity\Domain\Role;
use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Domain\NotAuthorizedException;
use LaCochera\Tests\Support\FixedClock;
use LaCochera\Tests\Support\InMemoryTimeQueries;
use LaCochera\Tests\Support\InMemoryUserDirectory;
use LaCochera\TimeTracking\Application\ExportTimeReport;
use LaCochera\TimeTracking\Domain\EntryMode;
use LaCochera\TimeTracking\Domain\TimeEntry;
use LaCochera\TimeTracking\Domain\TimeReportBuilder;
use LaCochera\TimeTracking\Infrastructure\CsvTimeReportWriter;
use LaCochera\TimeTracking\Infrastructure\PdfTimeReportWriter;
use PHPUnit\Framework\TestCase;

final class TimeReportTest extends TestCase
{
    private function at(string $dateTime): DateTimeImmutable
    {
        return new DateTimeImmutable($dateTime, new DateTimeZone('Europe/Madrid'));
    }

    /** @return list<TimeEntry> */
    private function entries(): array
    {
        $day = static fn (TimeEntry $e, int $id): TimeEntry => $e->withId($id);

        return [
            $day(TimeEntry::clockIn(1, $this->at('2027-03-01 09:00'), EntryMode::Office)->clockOut($this->at('2027-03-01 17:30')), 1),
            $day(TimeEntry::clockIn(1, $this->at('2027-03-31 09:00'), EntryMode::Remote)->startBreak($this->at('2027-03-31 13:00'))->endBreak($this->at('2027-03-31 13:30'))->clockOut($this->at('2027-03-31 17:00')), 2),
            $day(TimeEntry::clockIn(1, $this->at('2027-04-01 09:00'), EntryMode::Office)->clockOut($this->at('2027-04-01 10:00')), 3),
            $day(TimeEntry::manual(1, $this->at('2027-03-02 09:00'), $this->at('2027-03-02 17:00'), 0, EntryMode::Office, 'pendiente'), 4),
        ];
    }

    public function testReportListsOnlyCountedEntriesWithDailyAndMonthlyTotals(): void
    {
        $report = TimeReportBuilder::build('Chenoa', $this->entries(), LocalDate::fromString('2027-03-01'), LocalDate::fromString('2027-04-30'), $this->at('2027-05-02 10:00'));

        self::assertCount(3, $report->days);
        self::assertSame(8 * 60 + 30, $report->days[0]->workedMinutes);
        self::assertSame(['2027-03' => 8 * 60 + 30 + 7 * 60 + 30, '2027-04' => 60], $report->monthlyMinutes);
        self::assertSame(17 * 60, $report->totalMinutes());
    }

    public function testCsvHasHeaderRowsTotalsAndNeutralisesFormulas(): void
    {
        $report = TimeReportBuilder::build('=HYPERLINK("x")', $this->entries(), LocalDate::fromString('2027-03-01'), LocalDate::fromString('2027-04-30'), $this->at('2027-05-02 10:00'));

        $csv = (new CsvTimeReportWriter())->render($report);

        self::assertStringStartsWith("\xEF\xBB\xBFNombre;Fecha;Inicio;Fin;\"Pausa (min)\";Modalidad;Origen;\"Total del día\"", $csv);
        self::assertStringContainsString('01/03/2027;09:00;17:30;0;Oficina;Fichaje;"8:30 h"', $csv);
        self::assertStringContainsString('31/03/2027;09:00;17:00;30;Teletrabajo', $csv);
        self::assertStringContainsString('"Total 2027-03";;;;;;"16:00 h"', $csv);
        self::assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function testPdfIsAValidDocument(): void
    {
        $report = TimeReportBuilder::build('Chenoa Núñez', $this->entries(), LocalDate::fromString('2027-03-01'), LocalDate::fromString('2027-04-30'), $this->at('2027-05-02 10:00'));

        $pdf = (new PdfTimeReportWriter())->render($report);

        self::assertStringStartsWith('%PDF-', $pdf);
        self::assertStringContainsString('%%EOF', $pdf);
    }

    public function testPeopleCanExportTheirOwnReportButNotOthers(): void
    {
        $users = new InMemoryUserDirectory();
        $users->add(1, 'Chenoa');
        $users->add(2, 'Otra');
        $admin = new User(9, 'Admin', 'lc.admin', 'a@example.test', 'h', false, false, Role::Admin, Relationship::Partner, true, 1);
        $export = new ExportTimeReport($users, new InMemoryTimeQueries($this->entries()), new FixedClock($this->at('2027-05-02 10:00')));
        $from = LocalDate::fromString('2027-03-01');
        $to = LocalDate::fromString('2027-03-31');

        $own = $export->execute($users->get(1), 1, $from, $to, new CsvTimeReportWriter());
        self::assertSame('registro-jornada-lc.chenoa-2027-03-01-2027-03-31.csv', $own->filename);
        self::assertSame('text/csv; charset=utf-8', $own->contentType);
        self::assertSame('application/pdf', $export->execute($admin, 1, $from, $to, new PdfTimeReportWriter())->contentType);

        $this->expectException(NotAuthorizedException::class);
        $export->execute($users->get(2), 1, $from, $to, new CsvTimeReportWriter());
    }
}
