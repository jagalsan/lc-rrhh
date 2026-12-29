<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Infrastructure;

use FPDF;
use LaCochera\TimeTracking\Domain\Duration;
use LaCochera\TimeTracking\Domain\EntryMode;
use LaCochera\TimeTracking\Domain\TimeReport;
use LaCochera\TimeTracking\Domain\TimeReportWriter;

final class PdfTimeReportWriter implements TimeReportWriter
{
    private const COLUMN_WIDTHS = [26, 20, 20, 24, 32, 28, 40];
    private const ROW_HEIGHT = 7;

    public function contentType(): string
    {
        return 'application/pdf';
    }

    public function extension(): string
    {
        return 'pdf';
    }

    public function render(TimeReport $report): string
    {
        $pdf = new FPDF('P', 'mm', 'A4');
        $pdf->SetTitle($this->text('Registro de jornada'));
        $pdf->AddPage();
        $pdf->SetFont('Helvetica', 'B', 15);
        $pdf->Cell(0, 9, $this->text('Registro de jornada · La Cochera Studio'), 0, 1);
        $pdf->SetFont('Helvetica', '', 10);
        $pdf->Cell(0, 6, $this->text('Persona: ' . $report->personName), 0, 1);
        $pdf->Cell(0, 6, $this->text('Periodo: ' . $report->from->display() . ' - ' . $report->to->display()), 0, 1);
        $pdf->Cell(0, 6, $this->text('Generado el ' . $report->generatedAt->format('d/m/Y H:i') . ' (hora del servidor, Europe/Madrid)'), 0, 1);
        $pdf->Ln(3);

        $this->headerRow($pdf);
        $pdf->SetFont('Helvetica', '', 9);
        foreach ($report->days as $day) {
            foreach ($day->entries as $index => $entry) {
                $this->row($pdf, [
                    $day->date->display(),
                    $entry->startedAt->format('H:i'),
                    $entry->endedAt?->format('H:i') ?? '--',
                    $entry->breakMinutes . ' min',
                    $entry->mode === EntryMode::Remote ? 'Teletrabajo' : 'Oficina',
                    $entry->source->value === 'manual' ? 'Manual' : 'Fichaje',
                    $index === 0 ? 'Total día: ' . Duration::format($day->workedMinutes) : '',
                ]);
            }
        }
        $pdf->Ln(4);
        $pdf->SetFont('Helvetica', 'B', 10);
        foreach ($report->monthlyMinutes as $month => $minutes) {
            $pdf->Cell(0, 6, $this->text("Total {$month}: " . Duration::format($minutes)), 0, 1);
        }
        $pdf->Cell(0, 7, $this->text('Total del periodo: ' . Duration::format($report->totalMinutes())), 0, 1);

        return $pdf->Output('S');
    }

    private function headerRow(FPDF $pdf): void
    {
        $pdf->SetFont('Helvetica', 'B', 9);
        $pdf->SetFillColor(238, 238, 238);
        foreach (['Fecha', 'Inicio', 'Fin', 'Pausa', 'Modalidad', 'Origen', 'Total'] as $i => $title) {
            $pdf->Cell(self::COLUMN_WIDTHS[$i], self::ROW_HEIGHT, $this->text($title), 1, 0, 'L', true);
        }
        $pdf->Ln();
    }

    /** @param list<string> $cells */
    private function row(FPDF $pdf, array $cells): void
    {
        foreach ($cells as $i => $cell) {
            $pdf->Cell(self::COLUMN_WIDTHS[$i], self::ROW_HEIGHT, $this->text($cell), 1);
        }
        $pdf->Ln();
    }

    private function text(string $utf8): string
    {
        return (string) iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $utf8);
    }
}
