<?php

declare(strict_types=1);

namespace LaCochera\Projects\Domain;

/** Read model: an allocation together with the names needed to show it, loaded in one query. */
final class AllocationItem
{
    public function __construct(
        public readonly Allocation $allocation,
        public readonly string $userName,
        public readonly string $projectName,
        public readonly string $serviceName,
        public readonly string $projectColor,
    ) {
    }
}
