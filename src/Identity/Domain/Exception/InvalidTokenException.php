<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class InvalidTokenException extends DomainException
{
    public function __construct(string $message = 'Este enlace no es válido o ha caducado. Pide uno nuevo.')
    {
        parent::__construct($message);
    }
}
