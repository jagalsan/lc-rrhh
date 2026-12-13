<?php

declare(strict_types=1);

namespace LaCochera\Shared\Presentation;

use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Presentation\Http\Request;
use LaCochera\Shared\Presentation\Http\Response;
use LaCochera\Shared\Presentation\Http\View;

final class HomeController
{
    public function __construct(private readonly View $view)
    {
    }

    public function index(Request $request, User $user): Response
    {
        return $this->view->render('home/index', ['user' => $user], $user, 'Inicio');
    }
}
