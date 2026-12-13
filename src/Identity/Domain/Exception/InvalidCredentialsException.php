<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class InvalidCredentialsException extends DomainException
{
    public function __construct(string $message = 'Usuario o contraseña incorrectos.')
    {
        parent::__construct($message);
    }
}
