<?php

declare(strict_types=1);

namespace LaCochera\Absences\Presentation;

use LaCochera\Absences\Application\CancelAbsence;
use LaCochera\Absences\Application\GetVacationBalance;
use LaCochera\Absences\Application\ListAbsences;
use LaCochera\Absences\Application\RequestAbsence;
use LaCochera\Absences\Domain\BereavementRules;
use LaCochera\Absences\Domain\Kinship;
use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\Clock;
use LaCochera\Shared\Domain\DomainException;
use LaCochera\Shared\Presentation\Http\FormResponder;
use LaCochera\Shared\Presentation\Http\Request;
use LaCochera\Shared\Presentation\Http\Response;
use LaCochera\Shared\Presentation\Http\Session;
use LaCochera\Shared\Presentation\Http\View;

final class AbsenceController
{
    public function __construct(
        private readonly RequestAbsence $requestAbsence,
        private readonly CancelAbsence $cancelAbsence,
        private readonly ListAbsences $list,
        private readonly GetVacationBalance $balance,
        private readonly Clock $clock,
        private readonly View $view,
        private readonly FormResponder $forms,
        private readonly Session $session,
    ) {
    }

    public function index(Request $request, User $user): Response
    {
        $year = $request->queryInt('year') ?? (int) $this->clock->now()->format('Y');

        return $this->view->render('absences/index', [
            'year' => $year,
            'items' => $this->list->mine($user, $year),
            'balance' => $this->balance->execute($user, $year),
        ], $user, 'Mis ausencias');
    }

    public function showForm(Request $request, User $user): Response
    {
        return $this->view->render('absences/new', [
            'types' => $this->list->requestableTypes(),
            'kinships' => Kinship::cases(),
            'start' => $request->query('start'),
            'end' => $request->query('end'),
            'bereavementDeadlineWeeks' => BereavementRules::START_DEADLINE_WEEKS,
            'action' => '/absences',
            'people' => null,
        ], $user, 'Pedir ausencia');
    }

    public function create(Request $request, User $user): Response
    {
        try {
            $planned = $this->requestAbsence->execute($user, AbsenceFormParser::parse($request));
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, '/absences/new');
        }
        foreach ($planned->warnings as $warning) {
            $this->session->flash('warning', $warning);
        }

        return $this->forms->success($planned->absence->isPending() ? 'Solicitud enviada. Te avisaremos cuando se resuelva.' : 'Ausencia registrada.', '/absences');
    }

    public function cancel(Request $request, User $user): Response
    {
        try {
            $absence = $this->cancelAbsence->execute($user, $request->inputInt('id') ?? 0);
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, '/absences');
        }

        return $this->forms->success($absence->hasCancellationRequest() ? 'Hemos pedido la cancelación a un admin.' : 'Solicitud cancelada.', '/absences');
    }
}
