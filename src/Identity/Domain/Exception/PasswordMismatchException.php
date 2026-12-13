<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class PasswordMismatchException extends DomainException
{
    public function __construct(string $message = 'La contraseña actual no es correcta.')
    {
        parent::__construct($message);
    }
}
