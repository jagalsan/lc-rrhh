<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

use DateTimeImmutable;
use LaCochera\TimeTracking\Domain\Exception\CorrectionNotFoundException;

interface CorrectionRepository
{
    /** @throws CorrectionNotFoundException */
    public function get(int $id): CorrectionRequest;

    public function add(CorrectionRequest $request): CorrectionRequest;

    public function hasPendingForEntry(int $entryId): bool;

    /** @return list<CorrectionRequest> */
    public function pending(): array;

    public function recordDecision(CorrectionRequest $request, int $decidedBy, DateTimeImmutable $at, string $note): void;
}
