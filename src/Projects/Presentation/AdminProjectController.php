<?php

declare(strict_types=1);

namespace LaCochera\Projects\Presentation;

use LaCochera\Identity\Domain\User;
use LaCochera\Projects\Application\BuildCapacityReport;
use LaCochera\Projects\Application\BuildProjectReport;
use LaCochera\Projects\Application\ManageProjects;
use LaCochera\Projects\Application\ManageServices;
use LaCochera\Projects\Domain\Project;
use LaCochera\Projects\Domain\Service;
use LaCochera\Shared\Domain\Clock;
use LaCochera\Shared\Domain\DomainException;
use LaCochera\Shared\Domain\InvalidDateException;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Domain\Period;
use LaCochera\Shared\Presentation\Http\FormResponder;
use LaCochera\Shared\Presentation\Http\Request;
use LaCochera\Shared\Presentation\Http\Response;
use LaCochera\Shared\Presentation\Http\View;

final class AdminProjectController
{
    public function __construct(
        private readonly ManageProjects $projects,
        private readonly ManageServices $services,
        private readonly BuildProjectReport $report,
        private readonly BuildCapacityReport $capacity,
        private readonly Clock $clock,
        private readonly View $view,
        private readonly FormResponder $forms,
    ) {
    }

    public function projects(Request $request, User $user): Response
    {
        return $this->view->render('admin/projects', [
            'projects' => $this->projects->list($user),
            'editing' => $request->queryInt('id'),
        ], $user, 'Proyectos');
    }

    public function saveProject(Request $request, User $user): Response
    {
        $rate = str_replace(',', '.', $request->input('hourly_rate'));
        $fee = str_replace(',', '.', $request->input('monthly_fee'));
        try {
            $this->projects->save($user, new Project(
                $request->inputInt('id') ?? 0,
                trim($request->input('name')),
                trim($request->input('client_name')),
                $request->input('internal') === '1',
                $request->input('color') ?: '#FF3D00',
                $rate === '' ? null : (int) round(((float) $rate) * 100),
                $request->input('active') === '1',
                (int) $request->input('sort_order'),
                $fee === '' ? null : (int) round(((float) $fee) * 100),
            ));
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, '/admin/projects');
        }

        return $this->forms->success('Proyecto guardado.', '/admin/projects');
    }

    public function services(Request $request, User $user): Response
    {
        return $this->view->render('admin/services', [
            'services' => $this->services->list($user),
            'editing' => $request->queryInt('id'),
        ], $user, 'Servicios');
    }

    public function saveService(Request $request, User $user): Response
    {
        try {
            $this->services->save($user, new Service(
                $request->inputInt('id') ?? 0,
                trim($request->input('name')),
                $request->input('active') === '1',
                (int) $request->input('sort_order'),
            ));
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, '/admin/services');
        }

        return $this->forms->success('Servicio guardado.', '/admin/services');
    }

    public function report(Request $request, User $user): Response
    {
        $period = Period::containing($request->query('period') === Period::WEEK ? Period::WEEK : Period::MONTH, $this->anchor($request));

        return $this->view->render('admin/project_report', [
            'period' => $period,
        ] + $this->report->execute($user, $period->from, $period->to), $user, 'Rentabilidad');
    }

    public function capacity(Request $request, User $user): Response
    {
        $period = Period::containing(Period::WEEK, $this->anchor($request));

        return $this->view->render('admin/capacity', [
            'period' => $period,
            'rows' => $this->capacity->execute($user, $period->from, $period->to),
        ], $user, 'Capacidad');
    }

    private function anchor(Request $request): LocalDate
    {
        try {
            return $request->query('date') === '' ? LocalDate::of($this->clock->now()) : LocalDate::fromString($request->query('date'));
        } catch (InvalidDateException) {
            return LocalDate::of($this->clock->now());
        }
    }
}
