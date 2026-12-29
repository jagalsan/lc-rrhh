<?php

declare(strict_types=1);

namespace LaCochera\Projects\Presentation;

use LaCochera\Identity\Domain\User;
use LaCochera\Projects\Application\ListAllocations;
use LaCochera\Projects\Application\ManageProjects;
use LaCochera\Projects\Application\ManageServices;
use LaCochera\Projects\Application\SaveAllocation;
use LaCochera\Projects\Domain\Allocation;
use LaCochera\Shared\Domain\Clock;
use LaCochera\Shared\Domain\DomainException;
use LaCochera\Shared\Domain\InvalidDateException;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Domain\Period;
use LaCochera\Shared\Presentation\Http\FormResponder;
use LaCochera\Shared\Presentation\Http\Request;
use LaCochera\Shared\Presentation\Http\Response;
use LaCochera\Shared\Presentation\Http\View;

final class AllocationController
{
    public function __construct(
        private readonly SaveAllocation $saveAllocation,
        private readonly ListAllocations $listAllocations,
        private readonly ManageProjects $projects,
        private readonly ManageServices $services,
        private readonly Clock $clock,
        private readonly View $view,
        private readonly FormResponder $forms,
    ) {
    }

    public function index(Request $request, User $user): Response
    {
        $period = Period::containing($request->query('period') === Period::MONTH ? Period::MONTH : Period::WEEK, $this->anchor($request));
        $data = $this->listAllocations->execute($user, $user->id, $period->from, $period->to);
        $editing = null;
        $editId = $request->queryInt('id');
        if ($editId !== null) {
            foreach ($data['items'] as $item) {
                if ($item->allocation->id === $editId) {
                    $editing = $item->allocation;
                }
            }
        }

        return $this->view->render('allocations/mine', [
            'period' => $period,
            'items' => $data['items'],
            'billableMinutes' => $data['billableMinutes'],
            'nonBillableMinutes' => $data['nonBillableMinutes'],
            'projects' => $this->projects->active(),
            'services' => $this->services->active(),
            'editing' => $editing,
            'today' => LocalDate::of($this->clock->now()),
        ], $user, 'Mis horas');
    }

    public function save(Request $request, User $user): Response
    {
        $id = $request->inputInt('id') ?? 0;
        try {
            $this->saveAllocation->execute($user, new Allocation(
                $id,
                $user->id,
                $request->inputInt('project_id') ?? 0,
                $request->inputInt('service_id') ?? 0,
                LocalDate::fromString($request->input('date')),
                $this->minutes($request),
                $request->input('billable') === '1',
                trim($request->input('note')),
            ));
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, '/allocations');
        }

        return $this->forms->success($id === 0 ? 'Horas imputadas.' : 'Imputación actualizada.', '/allocations');
    }

    public function remove(Request $request, User $user): Response
    {
        try {
            $this->saveAllocation->remove($user, $request->inputInt('id') ?? 0);
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, '/allocations');
        }

        return $this->forms->success('Imputación eliminada.', '/allocations');
    }

    private function minutes(Request $request): int
    {
        $hours = str_replace(',', '.', $request->input('hours'));

        return $hours !== '' && is_numeric($hours) ? (int) round(((float) $hours) * 60) : ($request->inputInt('minutes') ?? 0);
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
