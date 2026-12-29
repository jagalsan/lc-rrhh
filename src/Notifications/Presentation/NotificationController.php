<?php

declare(strict_types=1);

namespace LaCochera\Notifications\Presentation;

use LaCochera\Identity\Domain\User;
use LaCochera\Notifications\Application\ListNotifications;
use LaCochera\Notifications\Application\MarkNotificationsRead;
use LaCochera\Notifications\Application\SaveNotificationSettings;
use LaCochera\Notifications\Domain\NotificationSettings;
use LaCochera\Shared\Domain\DomainException;
use LaCochera\Shared\Presentation\Http\FormResponder;
use LaCochera\Shared\Presentation\Http\Request;
use LaCochera\Shared\Presentation\Http\Response;
use LaCochera\Shared\Presentation\Http\View;

final class NotificationController
{
    public function __construct(
        private readonly ListNotifications $list,
        private readonly MarkNotificationsRead $markRead,
        private readonly SaveNotificationSettings $settings,
        private readonly View $view,
        private readonly FormResponder $forms,
    ) {
    }

    public function index(Request $request, User $user): Response
    {
        return $this->view->render('notifications/index', $this->list->execute($user), $user, 'Notificaciones');
    }

    public function readAll(Request $request, User $user): Response
    {
        $this->markRead->execute($user);

        return Response::redirect('/notifications');
    }

    public function badge(Request $request, User $user): Response
    {
        return Response::json(['unread' => $this->list->unreadCount($user)]);
    }

    public function settings(Request $request, User $user): Response
    {
        return $this->view->render('admin/settings', [
            'settings' => $this->settings->current($user),
        ], $user, 'Configuración');
    }

    public function saveSettings(Request $request, User $user): Response
    {
        try {
            $this->settings->execute($user, new NotificationSettings(
                $request->input('missing_clock_in') === '1',
                (int) $request->input('missing_clock_in_hour'),
                $request->input('open_entry') === '1',
                (int) $request->input('open_entry_hours'),
                $request->input('emails') === '1',
            ));
        } catch (DomainException $error) {
            return $this->forms->failure($request, $error, '/admin/settings');
        }

        return $this->forms->success('Configuración guardada.', '/admin/settings');
    }
}
