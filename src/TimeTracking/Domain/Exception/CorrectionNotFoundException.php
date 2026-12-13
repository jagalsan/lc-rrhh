<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class CorrectionNotFoundException extends DomainException
{
    public function __construct(string $message = 'No existe esa petición de corrección.')
    {
        parent::__construct($message);
    }
}
