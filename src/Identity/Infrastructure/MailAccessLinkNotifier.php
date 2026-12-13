<?php

declare(strict_types=1);

namespace LaCochera\Identity\Infrastructure;

use DateTimeImmutable;
use LaCochera\Identity\Domain\AccessLinkNotifier;
use LaCochera\Identity\Domain\AuthTokenType;
use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\EmailMessage;
use LaCochera\Shared\Domain\Mailer;

final class MailAccessLinkNotifier implements AccessLinkNotifier
{
    public function __construct(private readonly Mailer $mailer, private readonly string $baseUrl)
    {
    }

    public function send(User $person, AuthTokenType $type, string $plainToken, DateTimeImmutable $expiresAt): void
    {
        $message = match ($type) {
            AuthTokenType::Invite => new EmailMessage(
                $person->email,
                'Tu acceso a La Cochera Horarios',
                "Hola {$person->name},\n\nYa puedes entrar en La Cochera Horarios. Elige tu contraseña desde este enlace:\n\n{$this->baseUrl}/access/first?token={$plainToken}\n\nTu usuario es {$person->username}. El enlace funciona una sola vez y caduca el {$expiresAt->format('d/m/Y \a \l\a\s H:i')}.\n\nLa Cochera Horarios",
                'first_access',
                $person->id,
            ),
            AuthTokenType::Reset => new EmailMessage(
                $person->email,
                'Recuperar tu contraseña de La Cochera Horarios',
                "Hola {$person->name},\n\nHemos recibido una petición para cambiar tu contraseña. Si fuiste tú, usa este enlace:\n\n{$this->baseUrl}/password/reset?token={$plainToken}\n\nCaduca el {$expiresAt->format('d/m/Y \a \l\a\s H:i')} y solo se puede usar una vez. Si no lo pediste, ignora este mensaje: tu contraseña sigue igual.\n\nLa Cochera Horarios",
                'password_reset',
                $person->id,
            ),
        };
        $this->mailer->send($message);
    }
}
