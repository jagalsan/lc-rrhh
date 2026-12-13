<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class NoOpenEntryException extends DomainException
{
    public function __construct(string $message = 'No tienes ninguna jornada abierta.')
    {
        parent::__construct($message);
    }
}
