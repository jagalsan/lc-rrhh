<?php

declare(strict_types=1);

namespace LaCochera\Absences\Presentation;

use LaCochera\Absences\Application\BuildAnnualAbsenceReport;
use LaCochera\Absences\Application\CloseOpenAbsence;
use LaCochera\Absences\Application\DecideAbsence;
use LaCochera\Absences\Application\ManageAbsenceTypes;
use LaCochera\Absences\Application\ManageHolidays;
use LaCochera\Absences\Application\RecordAbsenceForUser;
use LaCochera\Absences\Application\ResolveAbsenceCancellation;
use LaCochera\Absences\Domain\AbsenceType;
use LaCochera\Absences\Domain\BereavementRules;
use LaCochera\Absences\Domain\DayKind;
use LaCochera\Absences\Domain\HolidayScope;
use LaCochera\Absences\Domain\Kinship;
use LaCochera\Identity\Application\ListUsers;
use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\Clock;
use LaCochera\Shared\Domain\DomainException;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Presentation\Http\FormResponder;
use LaCochera\Shared\Presentation\Http\Request;
use LaCochera\Shared\Presentation\Http\Response;
use LaCochera\Shared\Presentation\Http\Session;
use LaCochera\Shared\Presentation\Http\View;

final class AdminAbsenceController
{
    public function __construct(
        private readonly DecideAbsence $decide,
        private readonly ResolveAbsenceCancellation $resolveCancellation,
        private readonly RecordAbsenceForUser $record,
        private readonly CloseOpenAbsence $closeOpen,
        private readonly ManageAbsenceTypes $types,
        private readonly ManageHolidays $holidays,
        private readonly BuildAnnualAbsenceReport $annualReport,
        private readonly ListUsers $people,
        private readonly Clock $clock,
        private readonly View $view,
        private readonly FormResponder $forms,
        private readonly Session $session,
    ) {
    }

    public function decide(Request $request, User $user): Response
    {
        $id = $request->inputInt('id') ?? 0;
        $note = $request->input('note');
        try {
            match ($request->input('decision')) {
                'approve' => $this->decide->approve($user, $id, $note),
                'reject' => $this->decide->reject($user, $id, $note),
                'cancel_approve' => $this->resolveCancellation->execute($user, $id, true, $note),
                'cancel_reject' => $this->resolveCancellation->execute($user, $id, false, $note),
                default => throw new \LaCochera\Absences\Domain\Exception\InvalidAbsenceException('Decisión no válida.'),
            };
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, '/admin/requests');
        }

        return $this->forms->success('Hecho. La persona recibirá un aviso.', '/admin/requests');
    }

    public function showRecord(Request $request, User $user): Response
    {
        return $this->view->render('absences/new', [
            'types' => $this->types->list($user),
            'kinships' => Kinship::cases(),
            'start' => $request->query('start'),
            'end' => $request->query('end'),
            'bereavementDeadlineWeeks' => BereavementRules::START_DEADLINE_WEEKS,
            'action' => '/admin/absences',
            'people' => $this->people->team(),
        ], $user, 'Registrar ausencia');
    }

    public function record(Request $request, User $user): Response
    {
        try {
            $planned = $this->record->execute($user, $request->inputInt('user_id') ?? 0, AbsenceFormParser::parse($request));
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, '/admin/absences/new');
        }
        foreach ($planned->warnings as $warning) {
            $this->session->flash('warning', $warning);
        }

        return $this->forms->success('Ausencia registrada y aprobada.', '/calendar');
    }

    public function close(Request $request, User $user): Response
    {
        try {
            $this->closeOpen->execute($user, $request->inputInt('id') ?? 0, LocalDate::fromString($request->input('end')));
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, '/admin/requests');
        }

        return $this->forms->success('Fecha de fin guardada.', '/admin/requests');
    }

    public function types(Request $request, User $user): Response
    {
        return $this->view->render('admin/absence_types', [
            'types' => $this->types->list($user),
            'editing' => $request->queryInt('id'),
        ], $user, 'Tipos de ausencia');
    }

    public function saveType(Request $request, User $user): Response
    {
        $number = static fn (string $v): ?float => $v === '' ? null : (float) str_replace(',', '.', $v);
        try {
            $this->types->save($user, new AbsenceType(
                $request->inputInt('id') ?? 0,
                trim($request->input('name')),
                $request->input('color'),
                DayKind::tryFrom($request->input('day_kind')) ?? DayKind::Working,
                $request->input('paid') === '1',
                $request->input('requires_proof') === '1',
                $request->input('requires_approval') === '1',
                $number($request->input('annual_limit_days')),
                $number($request->input('max_days_per_request')),
                trim($request->input('legal_basis')),
                $request->input('hidden_from_peers') === '1',
                $request->input('requires_kinship') === '1',
                $request->input('open_ended') === '1',
                $request->input('counts_as_vacation') === '1',
                $request->input('active') === '1',
                (int) $request->input('sort_order'),
            ));
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, '/admin/absence-types');
        }

        return $this->forms->success('Tipo guardado.', '/admin/absence-types');
    }

    public function holidays(Request $request, User $user): Response
    {
        $year = $request->queryInt('year') ?? (int) $this->clock->now()->format('Y');

        return $this->view->render('admin/holidays', [
            'year' => $year,
            'holidays' => $this->holidays->forYear($user, $year),
            'scopes' => HolidayScope::cases(),
        ], $user, 'Festivos');
    }

    public function addHoliday(Request $request, User $user): Response
    {
        try {
            $date = LocalDate::fromString($request->input('date'));
            $this->holidays->add($user, $date, $request->input('name'), HolidayScope::tryFrom($request->input('scope')) ?? HolidayScope::Local);
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, '/admin/holidays');
        }

        return $this->forms->success('Festivo guardado.', '/admin/holidays?year=' . $date->year());
    }

    public function removeHoliday(Request $request, User $user): Response
    {
        $this->holidays->remove($user, $request->inputInt('id') ?? 0);

        return $this->forms->success('Festivo eliminado.', '/admin/holidays?year=' . max(1, (int) $request->input('year')));
    }

    public function annualReport(Request $request, User $user): Response
    {
        $year = $request->queryInt('year') ?? (int) $this->clock->now()->format('Y');

        return $this->view->render('admin/annual_report', [
            'year' => $year,
            'rows' => $this->annualReport->execute($user, $year),
        ], $user, 'Informe anual');
    }
}
