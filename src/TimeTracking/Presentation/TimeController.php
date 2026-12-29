<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Presentation;

use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\Clock;
use LaCochera\Shared\Domain\DomainException;
use LaCochera\Shared\Domain\InvalidDateException;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Domain\Period;
use LaCochera\Shared\Presentation\Http\FormResponder;
use LaCochera\Shared\Presentation\Http\Request;
use LaCochera\Shared\Presentation\Http\Response;
use LaCochera\Shared\Presentation\Http\View;
use LaCochera\TimeTracking\Application\ClockIn;
use LaCochera\TimeTracking\Application\ClockOut;
use LaCochera\TimeTracking\Application\CorrectionRequests;
use LaCochera\TimeTracking\Application\EndBreak;
use LaCochera\TimeTracking\Application\ExportTimeReport;
use LaCochera\TimeTracking\Application\GetTimeSummary;
use LaCochera\TimeTracking\Application\RegisterPastWorkday;
use LaCochera\TimeTracking\Application\ReviewTimeEntries;
use LaCochera\TimeTracking\Application\SaveWeekEntry;
use LaCochera\TimeTracking\Application\StartBreak;
use LaCochera\TimeTracking\Domain\EntryMode;
use LaCochera\TimeTracking\Domain\TimeEntryQueries;
use LaCochera\TimeTracking\Infrastructure\CsvTimeReportWriter;
use LaCochera\TimeTracking\Infrastructure\PdfTimeReportWriter;

final class TimeController
{
    public function __construct(
        private readonly ClockIn $clockIn,
        private readonly ClockOut $clockOut,
        private readonly StartBreak $startBreak,
        private readonly EndBreak $endBreak,
        private readonly RegisterPastWorkday $registerPastWorkday,
        private readonly GetTimeSummary $summary,
        private readonly ReviewTimeEntries $review,
        private readonly ExportTimeReport $export,
        private readonly CorrectionRequests $corrections,
        private readonly TimeEntryQueries $timeQueries,
        private readonly SaveWeekEntry $saveWeekEntry,
        private readonly Clock $clock,
        private readonly View $view,
        private readonly FormResponder $forms,
    ) {
    }

    public function clockIn(Request $request, User $user): Response
    {
        return $this->perform($request, fn () => $this->clockIn->execute($user->id, EntryMode::tryFrom($request->input('mode')) ?? EntryMode::Office), 'Entrada fichada. ¡A por el día!');
    }

    public function clockOut(Request $request, User $user): Response
    {
        return $this->perform($request, fn () => $this->clockOut->execute($user->id), 'Salida fichada. Hasta luego.');
    }

    public function startBreak(Request $request, User $user): Response
    {
        return $this->perform($request, fn () => $this->startBreak->execute($user->id), 'Pausa iniciada.');
    }

    public function endBreak(Request $request, User $user): Response
    {
        return $this->perform($request, fn () => $this->endBreak->execute($user->id), 'Pausa terminada.');
    }

    public function myTime(Request $request, User $user): Response
    {
        $period = Period::containing($request->query('period') === Period::MONTH ? Period::MONTH : Period::WEEK, $this->anchor($request));
        $summary = $this->summary->execute($user, $user->id, $period->from, $period->to);

        return $this->view->render('time/mine', ['period' => $period, 'summary' => $summary, 'now' => $this->clock->now()], $user, 'Mi jornada');
    }

    public function showPast(Request $request, User $user): Response
    {
        return $this->view->render('time/past', ['today' => LocalDate::of($this->clock->now())], $user, 'Registrar jornada pasada');
    }

    public function savePast(Request $request, User $user): Response
    {
        try {
            $this->registerPastWorkday->execute(
                $user->id,
                LocalDate::fromString($request->input('date')),
                $request->input('start'),
                $request->input('end'),
                max(0, (int) $request->input('break_minutes')),
                EntryMode::tryFrom($request->input('mode')) ?? EntryMode::Office,
                $request->input('reason'),
            );
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, '/time/past');
        }

        return $this->forms->success('Jornada enviada. Un admin la revisará.', '/time');
    }

    public function week(Request $request, User $user): Response
    {
        $week = $this->anchor($request)->startOfWeek();
        $entries = $this->timeQueries->betweenDates([$user->id], $week, $week->endOfWeek());
        $byDay = [];
        foreach ($entries as $entry) {
            $byDay[$entry->workDate->toString()][] = $entry;
        }

        return $this->view->render('time/week', [
            'week' => $week,
            'byDay' => $byDay,
            'today' => LocalDate::of($this->clock->now()),
            'now' => $this->clock->now(),
        ], $user, 'Mi semana');
    }

    public function saveWeek(Request $request, User $user): Response
    {
        $backTo = '/time/week?date=' . $request->input('date');
        try {
            $this->saveWeekEntry->execute(
                $user,
                $request->inputInt('entry_id'),
                LocalDate::fromString($request->input('date')),
                $request->input('start'),
                $request->input('end'),
                max(0, (int) $request->input('break_minutes')),
                EntryMode::tryFrom($request->input('mode')) ?? EntryMode::Office,
                $request->input('incidence') === '1',
                $request->input('reason'),
            );
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, $backTo);
        }

        return $this->forms->success('Fichaje guardado.', $backTo);
    }

    public function record(Request $request, User $user): Response
    {
        $page = max(1, $request->queryInt('page') ?? 1);
        $record = $this->review->ownRecord($user, $page);

        return $this->view->render('time/record', [
            'entries' => $record['entries'],
            'page' => $page,
            'pages' => max(1, (int) ceil($record['total'] / ReviewTimeEntries::PAGE_SIZE)),
        ], $user, 'Mi registro');
    }

    public function entry(Request $request, User $user): Response
    {
        try {
            $detail = $this->review->history($user, $request->queryInt('id') ?? 0);
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, '/record');
        }

        return $this->view->render('time/entry', $detail, $user, 'Detalle del fichaje');
    }

    public function requestCorrection(Request $request, User $user): Response
    {
        $id = $request->inputInt('id') ?? 0;
        try {
            $this->corrections->request(
                $user,
                $id,
                LocalDate::fromString($request->input('date')),
                $request->input('start'),
                $request->input('end'),
                max(0, (int) $request->input('break_minutes')),
                EntryMode::tryFrom($request->input('mode')) ?? EntryMode::Office,
                $request->input('reason'),
            );
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, '/time/entry?id=' . $id);
        }

        return $this->forms->success('Petición enviada. Un admin la revisará y el fichaje no cambia hasta entonces.', '/time/entry?id=' . $id);
    }

    public function export(Request $request, User $user): Response
    {
        $writer = $request->query('format') === 'pdf' ? new PdfTimeReportWriter() : new CsvTimeReportWriter();
        try {
            $file = $this->export->execute(
                $user,
                $request->queryInt('user') ?? $user->id,
                LocalDate::fromString($request->query('from')),
                LocalDate::fromString($request->query('to')),
                $writer,
            );
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, '/time');
        }

        return new Response($file->content, 200, [
            'Content-Type' => $file->contentType,
            'Content-Disposition' => 'attachment; filename="' . $file->filename . '"',
        ]);
    }

    private function anchor(Request $request): LocalDate
    {
        try {
            return $request->query('date') === '' ? LocalDate::of($this->clock->now()) : LocalDate::fromString($request->query('date'));
        } catch (InvalidDateException) {
            return LocalDate::of($this->clock->now());
        }
    }

    /** @param callable(): mixed $action */
    private function perform(Request $request, callable $action, string $success): Response
    {
        try {
            $action();
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, '/');
        }

        return $this->forms->success($success, '/');
    }
}
