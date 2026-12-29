<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class AbsenceTypeNotFoundException extends DomainException
{
    public function __construct(string $message = 'No existe ese tipo de ausencia.')
    {
        parent::__construct($message);
    }
}
