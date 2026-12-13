<?php

declare(strict_types=1);

namespace LaCochera\Shared\Domain;

use DateTimeImmutable;

interface Clock
{
    public function now(): DateTimeImmutable;
}
