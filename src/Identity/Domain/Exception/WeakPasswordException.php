<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain\Exception;

use LaCochera\Shared\Domain\DomainException;

final class WeakPasswordException extends DomainException
{
    public static function tooShort(int $minLength): self
    {
        return new self("La contraseña debe tener al menos {$minLength} caracteres.");
    }
}
