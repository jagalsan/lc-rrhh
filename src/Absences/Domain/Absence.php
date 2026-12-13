<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain;

use DateTimeImmutable;
use LaCochera\Absences\Domain\Exception\InvalidAbsenceStateException;
use LaCochera\Shared\Domain\LocalDate;

final class Absence
{
    public function __construct(
        public readonly int $id,
        public readonly int $userId,
        public readonly int $typeId,
        public readonly DateRange $range,
        public readonly bool $startsAtMidday,
        public readonly bool $endsAtMidday,
        public readonly float $days,
        public readonly AbsenceStatus $status,
        public readonly string $reason,
        public readonly ?Kinship $kinship,
        public readonly DateTimeImmutable $requestedAt,
        public readonly int $createdBy,
        public readonly ?int $decidedBy = null,
        public readonly ?DateTimeImmutable $decidedAt = null,
        public readonly string $decisionNote = '',
        public readonly ?DateTimeImmutable $cancellationRequestedAt = null,
    ) {
    }

    public function withId(int $id): self
    {
        return $this->copy(['id' => $id]);
    }

    public function isPending(): bool
    {
        return $this->status === AbsenceStatus::Pending;
    }

    public function isActive(): bool
    {
        return in_array($this->status, [AbsenceStatus::Pending, AbsenceStatus::Approved], true);
    }

    public function hasCancellationRequest(): bool
    {
        return $this->status === AbsenceStatus::Approved && $this->cancellationRequestedAt !== null;
    }

    public function approve(int $adminId, DateTimeImmutable $at, string $note): self
    {
        $this->assertPending();

        return $this->copy(['status' => AbsenceStatus::Approved, 'decidedBy' => $adminId, 'decidedAt' => $at, 'decisionNote' => $note]);
    }

    public function reject(int $adminId, DateTimeImmutable $at, string $note): self
    {
        $this->assertPending();

        return $this->copy(['status' => AbsenceStatus::Rejected, 'decidedBy' => $adminId, 'decidedAt' => $at, 'decisionNote' => $note]);
    }

    public function cancelWhilePending(): self
    {
        $this->assertPending();

        return $this->copy(['status' => AbsenceStatus::Cancelled]);
    }

    public function requestCancellation(DateTimeImmutable $at): self
    {
        if ($this->status !== AbsenceStatus::Approved) {
            throw new InvalidAbsenceStateException('Solo se puede pedir la cancelación de una ausencia aprobada.');
        }

        return $this->copy(['cancellationRequestedAt' => $at]);
    }

    public function resolveCancellation(bool $approved, int $adminId, DateTimeImmutable $at, string $note): self
    {
        if ($this->status !== AbsenceStatus::Approved) {
            throw new InvalidAbsenceStateException('Solo se puede cancelar una ausencia aprobada.');
        }

        return $approved
            ? $this->copy(['status' => AbsenceStatus::Cancelled, 'decidedBy' => $adminId, 'decidedAt' => $at, 'decisionNote' => $note])
            : $this->copy(['cancellationRequestedAt' => null]);
    }

    /** Fraction of the given date the person is off: 1.0 for a whole day, 0.5 when the range starts or ends at midday. */
    public function fractionOffOn(LocalDate $date): float
    {
        if (!$this->range->contains($date)) {
            return 0.0;
        }
        $isStart = $date->equals($this->range->start);
        $isEnd = $this->range->end !== null && $date->equals($this->range->end);

        return ($isStart && $this->startsAtMidday) || ($isEnd && $this->endsAtMidday) ? 0.5 : 1.0;
    }

    public function closeAt(LocalDate $end, float $days): self
    {
        return $this->copy(['range' => new DateRange($this->range->start, $end), 'days' => $days]);
    }

    private function assertPending(): void
    {
        if (!$this->isPending()) {
            throw new InvalidAbsenceStateException('Esta solicitud ya se resolvió.');
        }
    }

    /** @param array<string, mixed> $changes */
    private function copy(array $changes): self
    {
        $v = $changes + [
            'id' => $this->id, 'range' => $this->range, 'days' => $this->days, 'status' => $this->status,
            'decidedBy' => $this->decidedBy, 'decidedAt' => $this->decidedAt, 'decisionNote' => $this->decisionNote,
            'cancellationRequestedAt' => $this->cancellationRequestedAt,
        ];

        return new self(
            $v['id'],
            $this->userId,
            $this->typeId,
            $v['range'],
            $this->startsAtMidday,
            $this->endsAtMidday,
            $v['days'],
            $v['status'],
            $this->reason,
            $this->kinship,
            $this->requestedAt,
            $this->createdBy,
            $v['decidedBy'],
            $v['decidedAt'],
            $v['decisionNote'],
            $v['cancellationRequestedAt'],
        );
    }
}
