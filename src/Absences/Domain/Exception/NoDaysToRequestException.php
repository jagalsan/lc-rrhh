<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class NoDaysToRequestException extends DomainException
{
    public function __construct(string $message = 'Ese rango no contiene días que se puedan solicitar (fines de semana o festivos).')
    {
        parent::__construct($message);
    }
}
