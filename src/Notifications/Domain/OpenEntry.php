<?php

declare(strict_types=1);

namespace LaCochera\Notifications\Domain;

use DateTimeImmutable;
use LaCochera\Shared\Domain\LocalDate;

/** A time entry still open past the configured threshold. */
final class OpenEntry
{
    public function __construct(
        public readonly int $entryId,
        public readonly NotifiableUser $user,
        public readonly LocalDate $workDate,
        public readonly DateTimeImmutable $startedAt,
    ) {
    }
}
