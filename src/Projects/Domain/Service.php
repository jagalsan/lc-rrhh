<?php

declare(strict_types=1);

namespace LaCochera\Projects\Domain;

final class Service
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly bool $active,
        public readonly int $sortOrder = 0,
    ) {
    }
}
