<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class ReasonRequiredException extends DomainException
{
    public function __construct(string $message = 'El motivo es obligatorio.')
    {
        parent::__construct($message);
    }
}
