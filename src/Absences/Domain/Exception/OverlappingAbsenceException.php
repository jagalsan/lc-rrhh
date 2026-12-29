<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class OverlappingAbsenceException extends DomainException
{
    public function __construct(string $message = 'Ya tienes una ausencia pendiente o aprobada en esas fechas.')
    {
        parent::__construct($message);
    }
}
