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
        'Content-Security-Policy' => "default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:; frame-ancestors 'none'; form-action 'self'; base-uri 'self'",
        'X-Frame-Options' => 'DENY',
        'X-Content-Type-Options' => 'nosniff',
        'Referrer-Policy' => 'same-origin',
        'Strict-Transport-Security' => 'max-age=31536000',
        'X-Robots-Tag' => 'noindex, nofollow, noarchive',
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
        $this->app->view()->setCurrentPath($request->path);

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
        $skipsPrivacyNotice = in_array($route->access, [Access::SignedInEvenIfPasswordChangeIsPending, Access::SignedInBeforePrivacyNotice], true);
        if (!$user->hasAcceptedPrivacyNotice() && !$skipsPrivacyNotice) {
            return Response::redirect('/privacy');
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
        $time = $this->app->timeController();
        $adminTime = $this->app->adminTimeController();
        $absences = $this->app->absenceController();
        $adminAbsences = $this->app->adminAbsenceController();
        $calendar = $this->app->calendarController();
        $people = $this->app->peopleController();
        $access = $this->app->accessController();
        $requests = $this->app->adminRequestsController();
        $allocations = $this->app->allocationController();
        $adminProjects = $this->app->adminProjectController();
        $notifications = $this->app->notificationController();
        $pending = Access::SignedInEvenIfPasswordChangeIsPending;
        $member = Access::SignedIn;
        $admin = Access::Admin;

        return [
            Route::guest('GET', '/login', $auth->showLogin(...)),
            Route::guest('POST', '/login', $auth->login(...)),
            Route::guest('GET', '/forgot', $access->showForgot(...)),
            Route::guest('POST', '/forgot', $access->forgot(...)),
            Route::guest('GET', '/access/first', $access->showFirstAccess(...)),
            Route::guest('POST', '/access/first', $access->firstAccess(...)),
            Route::guest('GET', '/password/reset', $access->showReset(...)),
            Route::guest('POST', '/password/reset', $access->reset(...)),
            Route::signedIn('GET', '/privacy', Access::SignedInBeforePrivacyNotice, $access->showPrivacy(...)),
            Route::signedIn('POST', '/privacy', Access::SignedInBeforePrivacyNotice, $access->acceptPrivacy(...)),
            Route::signedIn('POST', '/logout', $pending, $auth->logout(...)),
            Route::signedIn('GET', '/password/change', $pending, $auth->showChangePassword(...)),
            Route::signedIn('POST', '/password/change', $pending, $auth->changePassword(...)),
            Route::signedIn('GET', '/', $member, $home->index(...)),
            Route::signedIn('POST', '/clock/in', $member, $time->clockIn(...)),
            Route::signedIn('POST', '/clock/out', $member, $time->clockOut(...)),
            Route::signedIn('POST', '/clock/break/start', $member, $time->startBreak(...)),
            Route::signedIn('POST', '/clock/break/end', $member, $time->endBreak(...)),
            Route::signedIn('GET', '/time', $member, $time->myTime(...)),
            Route::signedIn('GET', '/time/week', $member, $time->week(...)),
            Route::signedIn('POST', '/time/week', $member, $time->saveWeek(...)),
            Route::signedIn('GET', '/time/past', $member, $time->showPast(...)),
            Route::signedIn('POST', '/time/past', $member, $time->savePast(...)),
            Route::signedIn('GET', '/time/entry', $member, $time->entry(...)),
            Route::signedIn('POST', '/time/correction', $member, $time->requestCorrection(...)),
            Route::signedIn('GET', '/export', $member, $time->export(...)),
            Route::signedIn('GET', '/record', $member, $time->record(...)),
            Route::signedIn('GET', '/absences', $member, $absences->index(...)),
            Route::signedIn('GET', '/absences/new', $member, $absences->showForm(...)),
            Route::signedIn('POST', '/absences', $member, $absences->create(...)),
            Route::signedIn('POST', '/absences/cancel', $member, $absences->cancel(...)),
            Route::signedIn('GET', '/calendar', $member, $calendar->index(...)),
            Route::signedIn('GET', '/calendar/events', $member, $calendar->events(...)),
            Route::signedIn('GET', '/allocations', $member, $allocations->index(...)),
            Route::signedIn('POST', '/allocations', $member, $allocations->save(...)),
            Route::signedIn('POST', '/allocations/delete', $member, $allocations->remove(...)),
            Route::signedIn('GET', '/notifications', $member, $notifications->index(...)),
            Route::signedIn('POST', '/notifications/read', $member, $notifications->readAll(...)),
            Route::signedIn('GET', '/notifications/badge', $member, $notifications->badge(...)),
            Route::signedIn('GET', '/admin/settings', $admin, $notifications->settings(...)),
            Route::signedIn('POST', '/admin/settings', $admin, $notifications->saveSettings(...)),
            Route::signedIn('GET', '/admin/projects', $admin, $adminProjects->projects(...)),
            Route::signedIn('POST', '/admin/projects', $admin, $adminProjects->saveProject(...)),
            Route::signedIn('GET', '/admin/services', $admin, $adminProjects->services(...)),
            Route::signedIn('POST', '/admin/services', $admin, $adminProjects->saveService(...)),
            Route::signedIn('GET', '/admin/report/projects', $admin, $adminProjects->report(...)),
            Route::signedIn('GET', '/admin/capacity', $admin, $adminProjects->capacity(...)),
            Route::signedIn('GET', '/admin/requests', $admin, $requests->index(...)),
            Route::signedIn('POST', '/admin/absences/decide', $admin, $adminAbsences->decide(...)),
            Route::signedIn('POST', '/admin/time/decide', $admin, $adminTime->decide(...)),
            Route::signedIn('POST', '/admin/time/correction/decide', $admin, $adminTime->decideCorrection(...)),
            Route::signedIn('POST', '/admin/time/correct', $admin, $adminTime->correct(...)),
            Route::signedIn('GET', '/admin/time', $admin, $adminTime->timesheet(...)),
            Route::signedIn('GET', '/admin/incidents', $admin, $adminTime->incidents(...)),
            Route::signedIn('GET', '/admin/absences/new', $admin, $adminAbsences->showRecord(...)),
            Route::signedIn('POST', '/admin/absences', $admin, $adminAbsences->record(...)),
            Route::signedIn('POST', '/admin/absences/close', $admin, $adminAbsences->close(...)),
            Route::signedIn('GET', '/admin/absence-types', $admin, $adminAbsences->types(...)),
            Route::signedIn('POST', '/admin/absence-types', $admin, $adminAbsences->saveType(...)),
            Route::signedIn('GET', '/admin/holidays', $admin, $adminAbsences->holidays(...)),
            Route::signedIn('POST', '/admin/holidays', $admin, $adminAbsences->addHoliday(...)),
            Route::signedIn('POST', '/admin/holidays/remove', $admin, $adminAbsences->removeHoliday(...)),
            Route::signedIn('GET', '/admin/report/annual', $admin, $adminAbsences->annualReport(...)),
            Route::signedIn('GET', '/admin/people', $admin, $people->index(...)),
            Route::signedIn('GET', '/admin/people/edit', $admin, $people->edit(...)),
            Route::signedIn('POST', '/admin/people', $admin, $people->save(...)),
            Route::signedIn('POST', '/admin/people/first-access', $admin, $people->sendFirstAccess(...)),
            Route::signedIn('POST', '/admin/people/reset-password', $admin, $people->resetPassword(...)),
        ];
    }

    private function withSecurityHeaders(Response $response): Response
    {
        return $response->withHeaders(self::SECURITY_HEADERS);
    }
}
