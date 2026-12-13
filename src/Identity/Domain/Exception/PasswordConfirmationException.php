<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class PasswordConfirmationException extends DomainException
{
    public function __construct(string $message = 'La confirmación no coincide con la nueva contraseña.')
    {
        parent::__construct($message);
    }
}
