<?php
 
declare(strict_types=1);

namespace LaCochera\TimeTracking\Infrastructure;

use LaCochera\TimeTracking\Domain\Duration;
use LaCochera\TimeTracking\Domain\TimeReport;
use LaCochera\TimeTracking\Domain\TimeReportWriter;

final class CsvTimeReportWriter implements TimeReportWriter
{
    private const DELIMITER = ';';
    private const UTF8_BOM = "\xEF\xBB\xBF";
    private const FORMULA_PREFIXES = ['=', '+', '-', '@'];

    public function contentType(): string
    {
        return 'text/csv; charset=utf-8';
    }

    public function extension(): string
    {
        return 'csv';
    }

    public function render(TimeReport $report): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            throw new \RuntimeException('Cannot allocate memory stream.');
        }
        $this->row($handle, ['Nombre', 'Fecha', 'Inicio', 'Fin', 'Pausa (min)', 'Modalidad', 'Origen', 'Total del día']);
        foreach ($report->days as $day) {
            foreach ($day->entries as $index => $entry) {
                $this->row($handle, [
                    $report->personName,
                    $day->date->display(),
                    $entry->startedAt->format('H:i'),
                    $entry->endedAt?->format('H:i') ?? '',
                    (string) $entry->breakMinutes,
                    $entry->mode === \LaCochera\TimeTracking\Domain\EntryMode::Remote ? 'Teletrabajo' : 'Oficina',
                    $entry->source === \LaCochera\TimeTracking\Domain\EntrySource::Manual ? 'Manual' : 'Fichaje',
                    $index === 0 ? Duration::format($day->workedMinutes) : '',
                ]);
            }
        }
        foreach ($report->monthlyMinutes as $month => $minutes) {
            $this->row($handle, [$report->personName, 'Total ' . $month, '', '', '', '', '', Duration::format($minutes)]);
        }
        rewind($handle);

        return self::UTF8_BOM . (string) stream_get_contents($handle);
    }

    /**
     * @param resource     $handle
     * @param list<string> $fields
     */
    private function row($handle, array $fields): void
    {
        fputcsv($handle, array_map($this->neutralise(...), $fields), self::DELIMITER, '"', '\\', "\r\n");
    }

    private function neutralise(string $field): string
    {
        return $field !== '' && in_array($field[0], self::FORMULA_PREFIXES, true) ? "'" . $field : $field;
    }
}
