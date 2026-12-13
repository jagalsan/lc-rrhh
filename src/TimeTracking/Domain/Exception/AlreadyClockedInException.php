<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class AlreadyClockedInException extends DomainException
{
    public function __construct(string $message = 'Ya tienes una jornada abierta. Ficha la salida antes de empezar otra.')
    {
        parent::__construct($message);
    }
}
