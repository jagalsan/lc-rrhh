<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class NoBreakInProgressException extends DomainException
{
    public function __construct(string $message = 'No hay ninguna pausa en curso.')
    {
        parent::__construct($message);
    }
}
