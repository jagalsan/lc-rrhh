<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class TooManyLoginAttemptsException extends DomainException
{
    public function __construct(string $message = 'Demasiados intentos fallidos. Espera unos minutos antes de volver a intentarlo.')
    {
        parent::__construct($message);
    }
}
