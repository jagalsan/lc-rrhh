<?php

declare(strict_types=1);

namespace LaCochera\Shared\Domain;

final class NotAuthorizedException extends DomainException
{
    public function __construct(string $message = 'No tienes permiso para hacer esto.')
    {
        parent::__construct($message);
    }
}
