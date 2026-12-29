<?php

declare(strict_types=1);

namespace LaCochera\Shared\Presentation\Http;

use LaCochera\Shared\Domain\DomainException;

final class FormResponder
{
    public const OLD_INPUT_KEY = 'old_input';

    public function __construct(private readonly Session $session)
    {
    }

    public function failure(Request $request, DomainException $error, string $backTo): Response
    {
        $this->session->flash('error', $error->getMessage());
        $this->session->remember(self::OLD_INPUT_KEY, $request->textFields());

        return Response::redirect($backTo);
    }

    public function success(string $message, string $redirectTo): Response
    {
        $this->session->flash('success', $message);

        return Response::redirect($redirectTo);
    }
}
