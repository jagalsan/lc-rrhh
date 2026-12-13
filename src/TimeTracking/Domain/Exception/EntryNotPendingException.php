<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class EntryNotPendingException extends DomainException
{
    public function __construct(string $message = 'Este fichaje no está pendiente de aprobación.')
    {
        parent::__construct($message);
    }
}
