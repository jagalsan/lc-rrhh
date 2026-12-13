<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain;

interface TokenGenerator
{
    public function generate(): string;
}
