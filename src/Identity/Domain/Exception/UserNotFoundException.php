<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class UserNotFoundException extends DomainException
{
    public function __construct(string $message = 'No existe esa persona.')
    {
        parent::__construct($message);
    }
}
