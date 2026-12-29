<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class FutureWorkdayException extends DomainException
{
    public function __construct(string $message = 'Solo se pueden registrar jornadas ya terminadas.')
    {
        parent::__construct($message);
    }
}
