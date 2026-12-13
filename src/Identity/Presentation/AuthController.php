<?php

declare(strict_types=1);

namespace LaCochera\Identity\Presentation;

use LaCochera\Identity\Application\ChangePassword;
use LaCochera\Identity\Application\LogIn;
use LaCochera\Identity\Domain\Exception\InvalidCredentialsException;
use LaCochera\Identity\Domain\Exception\PasswordConfirmationException;
use LaCochera\Identity\Domain\Exception\PasswordMismatchException;
use LaCochera\Identity\Domain\Exception\TooManyLoginAttemptsException;
use LaCochera\Identity\Domain\Exception\WeakPasswordException;
use LaCochera\Identity\Domain\PasswordPolicy;
use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Presentation\Http\Request;
use LaCochera\Shared\Presentation\Http\Response;
use LaCochera\Shared\Presentation\Http\Session;
use LaCochera\Shared\Presentation\Http\View;

final class AuthController
{
    public function __construct(
        private readonly LogIn $logIn,
        private readonly ChangePassword $changePassword,
        private readonly SessionAuthenticator $authenticator,
        private readonly Session $session,
        private readonly View $view,
    ) {
    }

    public function showLogin(Request $request): Response
    {
        return $this->view->render('identity/login', ['username' => ''], null, 'Entrar');
    }

    public function login(Request $request): Response
    {
        try {
            $user = $this->logIn->execute($request->input('username'), $request->input('password'), $request->ip);
        } catch (InvalidCredentialsException | TooManyLoginAttemptsException $error) {
            $this->session->flash('error', $error->getMessage());

            return $this->view->render('identity/login', ['username' => $request->input('username')], null, 'Entrar');
        }
        $this->authenticator->signIn($user);

        return Response::redirect($user->mustChangePassword ? '/password/change' : '/');
    }

    public function logout(Request $request): Response
    {
        $this->authenticator->signOut();

        return Response::redirect('/login');
    }

    public function showChangePassword(Request $request, User $user): Response
    {
        return $this->renderChangePassword($user);
    }

    public function changePassword(Request $request, User $user): Response
    {
        try {
            $version = $this->changePassword->execute(
                $user->id,
                $request->input('current_password'),
                $request->input('new_password'),
                $request->input('confirmation'),
            );
        } catch (PasswordMismatchException | PasswordConfirmationException | WeakPasswordException $error) {
            $this->session->flash('error', $error->getMessage());

            return $this->renderChangePassword($user);
        }
        $this->authenticator->adoptSessionVersion($version);
        $this->session->flash('success', 'Contraseña cambiada. Las demás sesiones se han cerrado.');

        return Response::redirect('/');
    }

    private function renderChangePassword(User $user): Response
    {
        return $this->view->render(
            'identity/change_password',
            ['minLength' => PasswordPolicy::MIN_LENGTH, 'forced' => $user->mustChangePassword],
            $user,
            'Cambiar contraseña',
        );
    }
}
