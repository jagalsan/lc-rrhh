<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class OverlappingTimeEntryException extends DomainException
{
    public function __construct(string $message = 'Esa jornada se solapa con otra ya registrada.')
    {
        parent::__construct($message);
    }
}
