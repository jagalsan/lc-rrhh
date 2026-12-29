<?php

declare(strict_types=1);

namespace LaCochera\Projects\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class ProjectNotFoundException extends DomainException
{
    public function __construct()
    {
        parent::__construct('Proyecto no encontrado.');
    }
}
