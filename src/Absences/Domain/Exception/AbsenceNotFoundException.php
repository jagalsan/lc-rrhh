<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class AbsenceNotFoundException extends DomainException
{
    public function __construct(string $message = 'No existe esa ausencia.')
    {
        parent::__construct($message);
    }
}
