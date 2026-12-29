<?php

declare(strict_types=1);

namespace LaCochera\Tests\Support;

use DateTimeImmutable;
use LaCochera\TimeTracking\Domain\CorrectionRepository;
use LaCochera\TimeTracking\Domain\CorrectionRequest;
use LaCochera\TimeTracking\Domain\Exception\CorrectionNotFoundException;

final class InMemoryCorrections implements CorrectionRepository
{
    /** @var array<int, CorrectionRequest> */
    public array $requests = [];

    public function get(int $id): CorrectionRequest
    {
        return $this->requests[$id] ?? throw new CorrectionNotFoundException();
    }

    public function add(CorrectionRequest $request): CorrectionRequest
    {
        $saved = $request->withId(count($this->requests) + 1);

        return $this->requests[$saved->id] = $saved;
    }

    public function hasPendingForEntry(int $entryId): bool
    {
        return array_filter($this->requests, static fn (CorrectionRequest $r): bool => $r->entryId === $entryId && $r->status === CorrectionRequest::STATUS_PENDING) !== [];
    }

    public function pending(): array
    {
        return array_values(array_filter($this->requests, static fn (CorrectionRequest $r): bool => $r->status === CorrectionRequest::STATUS_PENDING));
    }

    public function recordDecision(CorrectionRequest $request, int $decidedBy, DateTimeImmutable $at, string $note): void
    {
        $this->requests[$request->id] = $request;
    }
}
