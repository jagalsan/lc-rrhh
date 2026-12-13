<?php

declare(strict_types=1);

namespace LaCochera\Bootstrap;

use LaCochera\Shared\Presentation\Http\Access;
use LaCochera\Shared\Presentation\Http\Csrf;
use LaCochera\Shared\Presentation\Http\Request;
use LaCochera\Shared\Presentation\Http\Response;
use LaCochera\Shared\Presentation\Http\Route;

final class Kernel
{
    private const SECURITY_HEADERS = [
        'Content-Security-Policy' => "default-src 'self'; img-src 'self' data:; frame-ancestors 'none'; form-action 'self'; base-uri 'self'",
        'X-Frame-Options' => 'DENY',
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'same-origin',
        'Strict-Transport-Security' => 'max-age=31536000',
        'Cache-Control' => 'no-store',
    ];

    public function __construct(private readonly Application $app)
    {
    }

    public function handle(Request $request): Response
    {
        if ($request->path === '/_migrate') {
            return $this->withSecurityHeaders($this->migrate($request));
        }
        $this->app->session()->start(!$this->app->config()->isLocal());

        return $this->withSecurityHeaders($this->dispatch($request));
    }

    private function migrate(Request $request): Response
    {
        return $request->isPost()
            ? $this->app->migrateController()->run($request)
            : Response::text('Method not allowed', 405);
    }

    private function dispatch(Request $request): Response
    {
        $route = $this->findRoute($request);
        if ($route === null) {
            return Response::text('Página no encontrada', 404);
        }
        if ($request->isPost() && !$this->app->csrf()->isValid($request->input(Csrf::FIELD))) {
            return Response::text('Solicitud no válida. Recarga la página e inténtalo de nuevo.', 419);
        }
        $user = $this->app->authenticator()->currentUser();
        if ($route->access === Access::Public) {
            return $user !== null && $request->path === '/login' ? Response::redirect('/') : ($route->handler)($request, null);
        }
        if ($user === null) {
            return Response::redirect('/login');
        }
        if ($user->mustChangePassword && $route->access !== Access::SignedInEvenIfPasswordChangeIsPending) {
            return Response::redirect('/password/change');
        }
        if ($route->access === Access::Admin && !$user->isAdmin()) {
            return Response::text('No tienes permiso para ver esta página.', 403);
        }

        return ($route->handler)($request, $user);
    }

    private function findRoute(Request $request): ?Route
    {
        foreach ($this->routes() as $route) {
            if ($route->method === $request->method && $route->path === $request->path) {
                return $route;
            }
        }

        return null;
    }

    /** @return list<Route> */
    private function routes(): array
    {
        $auth = $this->app->authController();
        $home = $this->app->homeController();

        return [
            Route::guest('GET', '/login', $auth->showLogin(...)),
            Route::guest('POST', '/login', $auth->login(...)),
            Route::signedIn('POST', '/logout', Access::SignedInEvenIfPasswordChangeIsPending, $auth->logout(...)),
            Route::signedIn('GET', '/password/change', Access::SignedInEvenIfPasswordChangeIsPending, $auth->showChangePassword(...)),
            Route::signedIn('POST', '/password/change', Access::SignedInEvenIfPasswordChangeIsPending, $auth->changePassword(...)),
            Route::signedIn('GET', '/', Access::SignedIn, $home->index(...)),
        ];
    }

    private function withSecurityHeaders(Response $response): Response
    {
        return $response->withHeaders(self::SECURITY_HEADERS);
    }
}
