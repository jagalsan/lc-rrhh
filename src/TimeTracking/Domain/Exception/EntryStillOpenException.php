<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class EntryStillOpenException extends DomainException
{
    public function __construct(string $message = 'Este fichaje sigue abierto: ficha la salida o pide a un admin que lo corrija.')
    {
        parent::__construct($message);
    }
}
