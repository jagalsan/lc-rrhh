<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class CorrectionAlreadyRequestedException extends DomainException
{
    public function __construct(string $message = 'Ya hay una corrección pendiente para este fichaje.')
    {
        parent::__construct($message);
    }
}
