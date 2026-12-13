<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

use DateTimeImmutable;
use LaCochera\TimeTracking\Domain\Exception\CorrectionNotPendingException;

final class CorrectionRequest
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    public function __construct(
        public readonly int $id,
        public readonly int $entryId,
        public readonly int $requestedBy,
        public readonly DateTimeImmutable $requestedAt,
        public readonly DateTimeImmutable $proposedStart,
        public readonly ?DateTimeImmutable $proposedEnd,
        public readonly int $proposedBreakMinutes,
        public readonly EntryMode $proposedMode,
        public readonly string $reason,
        public readonly string $status = self::STATUS_PENDING,
    ) {
    }

    public function withId(int $id): self
    {
        return new self($id, $this->entryId, $this->requestedBy, $this->requestedAt, $this->proposedStart, $this->proposedEnd, $this->proposedBreakMinutes, $this->proposedMode, $this->reason, $this->status);
    }

    public function decided(bool $approved): self
    {
        if ($this->status !== self::STATUS_PENDING) {
            throw new CorrectionNotPendingException();
        }

        return new self($this->id, $this->entryId, $this->requestedBy, $this->requestedAt, $this->proposedStart, $this->proposedEnd, $this->proposedBreakMinutes, $this->proposedMode, $this->reason, $approved ? self::STATUS_APPROVED : self::STATUS_REJECTED);
    }
}
