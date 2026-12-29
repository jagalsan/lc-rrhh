<?php

declare(strict_types=1);

namespace LaCochera\Identity\Presentation;

use LaCochera\Identity\Application\AcceptPrivacyNotice;
use LaCochera\Identity\Application\RequestPasswordReset;
use LaCochera\Identity\Application\SetPasswordFromToken;
use LaCochera\Identity\Domain\AuthTokenType;
use LaCochera\Identity\Domain\PasswordPolicy;
use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\DomainException;
use LaCochera\Shared\Presentation\Http\FormResponder;
use LaCochera\Shared\Presentation\Http\Request;
use LaCochera\Shared\Presentation\Http\Response;
use LaCochera\Shared\Presentation\Http\Session;
use LaCochera\Shared\Presentation\Http\View;

final class AccessController
{
    private const FORGOT_CONFIRMATION = 'Si la cuenta existe, te hemos enviado un email con un enlace para elegir una contraseña nueva. Caduca en una hora.';

    public function __construct(
        private readonly RequestPasswordReset $requestReset,
        private readonly SetPasswordFromToken $setPassword,
        private readonly AcceptPrivacyNotice $acceptPrivacy,
        private readonly View $view,
        private readonly FormResponder $forms,
        private readonly Session $session,
    ) {
    }

    public function showForgot(Request $request): Response
    {
        return $this->view->render('identity/forgot', [], null, 'Recuperar contraseña');
    }

    public function forgot(Request $request): Response
    {
        $this->requestReset->execute($request->input('login'), $request->ip);

        return $this->forms->success(self::FORGOT_CONFIRMATION, '/login');
    }

    public function showFirstAccess(Request $request): Response
    {
        return $this->showSetPassword($request, AuthTokenType::Invite, '/access/first', 'Elige tu contraseña');
    }

    public function firstAccess(Request $request): Response
    {
        return $this->saveNewPassword($request, AuthTokenType::Invite, '/access/first');
    }

    public function showReset(Request $request): Response
    {
        return $this->showSetPassword($request, AuthTokenType::Reset, '/password/reset', 'Nueva contraseña');
    }

    public function reset(Request $request): Response
    {
        return $this->saveNewPassword($request, AuthTokenType::Reset, '/password/reset');
    }

    public function showPrivacy(Request $request, User $user): Response
    {
        return $this->view->render('identity/privacy', ['accepted' => $user->hasAcceptedPrivacyNotice()], $user, 'Aviso de privacidad');
    }

    public function acceptPrivacy(Request $request, User $user): Response
    {
        $this->acceptPrivacy->execute($user->id);

        return Response::redirect('/');
    }

    private function showSetPassword(Request $request, AuthTokenType $type, string $action, string $title): Response
    {
        $token = $request->query('token');
        try {
            $this->setPassword->assertUsable($token, $type);
        } catch (DomainException $error) {
            $this->session->flash('error', $error->getMessage());

            return Response::redirect('/login');
        }

        return $this->view->render('identity/set_password', [
            'action' => $action,
            'token' => $token,
            'minLength' => PasswordPolicy::MIN_LENGTH,
            'heading' => $title,
        ], null, $title);
    }

    private function saveNewPassword(Request $request, AuthTokenType $type, string $path): Response
    {
        $token = $request->input('token');
        try {
            $this->setPassword->execute($token, $type, $request->input('new_password'), $request->input('confirmation'));
        } catch (DomainException $error) {
            $this->session->flash('error', $error->getMessage());

            return Response::redirect($path . '?token=' . rawurlencode($token));
        }

        return $this->forms->success('Contraseña guardada. Ya puedes entrar.', '/login');
    }
}
