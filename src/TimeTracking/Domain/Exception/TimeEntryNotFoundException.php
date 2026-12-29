<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class TimeEntryNotFoundException extends DomainException
{
    public function __construct(string $message = 'No existe ese fichaje.')
    {
        parent::__construct($message);
    }
}
