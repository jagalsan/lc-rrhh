<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class BreakAlreadyStartedException extends DomainException
{
    public function __construct(string $message = 'Ya estás en pausa.')
    {
        parent::__construct($message);
    }
}
