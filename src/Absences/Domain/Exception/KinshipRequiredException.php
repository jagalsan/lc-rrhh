<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class KinshipRequiredException extends DomainException
{
    public function __construct(string $message = 'Indica el parentesco de la persona fallecida o ingresada.')
    {
        parent::__construct($message);
    }
}
