<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class CorrectionNotPendingException extends DomainException
{
    public function __construct(string $message = 'Esta petición de corrección ya se resolvió.')
    {
        parent::__construct($message);
    }
}
