<?php

declare(strict_types=1);

namespace LaCochera\Identity\Presentation;

use LaCochera\Identity\Application\ListUsers;
use LaCochera\Identity\Application\SaveUser;
use LaCochera\Identity\Application\SendAccessLink;
use LaCochera\Identity\Domain\Relationship;
use LaCochera\Identity\Domain\Role;
use LaCochera\Identity\Domain\User;
use LaCochera\Identity\Domain\UserProfile;
use LaCochera\Shared\Domain\DomainException;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Presentation\Http\FormResponder;
use LaCochera\Shared\Presentation\Http\Request;
use LaCochera\Shared\Presentation\Http\Response;
use LaCochera\Shared\Presentation\Http\View;

final class PeopleController
{
    public function __construct(
        private readonly ListUsers $people,
        private readonly SaveUser $saveUser,
        private readonly SendAccessLink $accessLinks,
        private readonly View $view,
        private readonly FormResponder $forms,
    ) {
    }

    public function index(Request $request, User $user): Response
    {
        return $this->view->render('admin/people', ['people' => $this->people->all($user)], $user, 'Personas');
    }

    public function edit(Request $request, User $user): Response
    {
        $id = $request->queryInt('id');
        $person = null;
        foreach ($this->people->all($user) as $candidate) {
            if ($candidate->id === $id) {
                $person = $candidate;
            }
        }

        return $this->view->render('admin/person_form', ['person' => $person], $user, $person === null ? 'Nueva persona' : $person->name);
    }

    public function save(Request $request, User $user): Response
    {
        $id = $request->inputInt('id') ?? 0;
        try {
            $profile = $this->profile($request);
            if ($id === 0) {
                $id = $this->saveUser->create($user, $profile, $request->input('username'));
            } else {
                $this->saveUser->update($user, $id, $profile);
            }
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, $id === 0 ? '/admin/people/edit' : '/admin/people/edit?id=' . $id);
        }

        return $this->forms->success('Persona guardada.', '/admin/people');
    }

    public function sendFirstAccess(Request $request, User $user): Response
    {
        return $this->sendLink($request, fn (int $id) => $this->accessLinks->sendFirstAccessLink($user, $id), 'Enlace de primer acceso enviado. Caduca a los 7 días.');
    }

    public function resetPassword(Request $request, User $user): Response
    {
        return $this->sendLink($request, fn (int $id) => $this->accessLinks->resetPasswordForUser($user, $id), 'Sesiones cerradas y enlace enviado para elegir una contraseña nueva.');
    }

    /** @param callable(int): void $send */
    private function sendLink(Request $request, callable $send, string $success): Response
    {
        $id = $request->inputInt('id') ?? 0;
        $back = '/admin/people/edit?id=' . $id;
        try {
            $send($id);
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, $back);
        }

        return $this->forms->success($success, $back);
    }

    private function profile(Request $request): UserProfile
    {
        $date = static fn (string $v): ?LocalDate => $v === '' ? null : LocalDate::fromString($v);
        $decimal = static fn (string $v): float => (float) str_replace(',', '.', $v);

        return new UserProfile(
            trim($request->input('name')),
            trim($request->input('email')),
            Role::tryFrom($request->input('role')) ?? Role::Employee,
            Relationship::tryFrom($request->input('relationship')) ?? Relationship::Employment,
            $request->input('tracks_time') === '1',
            $decimal($request->input('weekly_hours')),
            array_map('intval', $request->inputList('workdays')),
            $date($request->input('start_date')),
            $date($request->input('end_date')),
            $decimal($request->input('vacation_days_per_year')),
            $request->input('active') === '1',
            $request->input('hourly_cost') === '' ? null : (int) round($decimal($request->input('hourly_cost')) * 100),
        );
    }
}
