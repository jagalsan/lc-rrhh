<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

use DateTimeImmutable;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\TimeTracking\Domain\Exception\BreakAlreadyStartedException;
use LaCochera\TimeTracking\Domain\Exception\InvalidTimeRangeException;
use LaCochera\TimeTracking\Domain\Exception\NoBreakInProgressException;

final class TimeEntry
{
    private function __construct(
        public readonly int $id,
        public readonly int $userId,
        public readonly LocalDate $workDate,
        public readonly DateTimeImmutable $startedAt,
        public readonly ?DateTimeImmutable $endedAt,
        public readonly int $breakMinutes,
        public readonly ?DateTimeImmutable $breakStartedAt,
        public readonly EntryMode $mode,
        public readonly EntrySource $source,
        public readonly EntryStatus $status,
        public readonly string $note,
    ) {
    }

    public static function clockIn(int $userId, DateTimeImmutable $now, EntryMode $mode): self
    {
        return new self(0, $userId, LocalDate::of($now), $now, null, 0, null, $mode, EntrySource::Clock, EntryStatus::Open, '');
    }

    public static function manual(
        int $userId,
        DateTimeImmutable $startedAt,
        DateTimeImmutable $endedAt,
        int $breakMinutes,
        EntryMode $mode,
        string $note,
    ): self {
        self::assertValidRange($startedAt, $endedAt, $breakMinutes);

        return new self(
            0,
            $userId,
            LocalDate::of($startedAt),
            $startedAt,
            $endedAt,
            $breakMinutes,
            null,
            $mode,
            EntrySource::Manual,
            EntryStatus::PendingApproval,
            $note,
        );
    }

    /** @param array<string, mixed> $row */
    public static function restore(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['user_id'],
            LocalDate::fromString((string) $row['work_date']),
            $row['started_at'],
            $row['ended_at'],
            (int) $row['break_minutes'],
            $row['break_started_at'],
            EntryMode::from((string) $row['mode']),
            EntrySource::from((string) $row['source']),
            EntryStatus::from((string) $row['status']),
            (string) $row['note'],
        );
    }

    public function withId(int $id): self
    {
        return $this->copy(['id' => $id]);
    }

    public function isOpen(): bool
    {
        return $this->status === EntryStatus::Open;
    }

    public function isOnBreak(): bool
    {
        return $this->breakStartedAt !== null;
    }

    public function countsTowardsHours(): bool
    {
        return in_array($this->status, [EntryStatus::Open, EntryStatus::Closed, EntryStatus::Approved], true);
    }

    public function startBreak(DateTimeImmutable $now): self
    {
        if ($this->isOnBreak()) {
            throw new BreakAlreadyStartedException();
        }

        return $this->copy(['breakStartedAt' => $now]);
    }

    public function endBreak(DateTimeImmutable $now): self
    {
        if ($this->breakStartedAt === null) {
            throw new NoBreakInProgressException();
        }

        return $this->copy([
            'breakMinutes' => $this->breakMinutes + self::minutesBetween($this->breakStartedAt, $now),
            'breakStartedAt' => null,
        ]);
    }

    public function clockOut(DateTimeImmutable $now): self
    {
        $settled = $this->isOnBreak() ? $this->endBreak($now) : $this;
        self::assertValidRange($this->startedAt, $now, $settled->breakMinutes);

        return $settled->copy(['endedAt' => $now, 'status' => EntryStatus::Closed]);
    }

    public function amend(
        DateTimeImmutable $startedAt,
        ?DateTimeImmutable $endedAt,
        int $breakMinutes,
        EntryMode $mode,
    ): self {
        if ($endedAt !== null) {
            self::assertValidRange($startedAt, $endedAt, $breakMinutes);
        }
        $status = $endedAt !== null && $this->isOpen() ? EntryStatus::Closed : $this->status;

        return $this->copy([
            'workDate' => LocalDate::of($startedAt),
            'startedAt' => $startedAt,
            'endedAt' => $endedAt,
            'breakMinutes' => $breakMinutes,
            'breakStartedAt' => $endedAt === null ? $this->breakStartedAt : null,
            'mode' => $mode,
            'status' => $status,
        ]);
    }

    public function decide(bool $approved): self
    {
        return $this->copy(['status' => $approved ? EntryStatus::Approved : EntryStatus::Rejected]);
    }

    public function workedMinutes(DateTimeImmutable $now): int
    {
        $end = $this->endedAt ?? $now;
        $currentBreak = $this->breakStartedAt === null ? 0 : self::minutesBetween($this->breakStartedAt, $end);

        return max(0, self::minutesBetween($this->startedAt, $end) - $this->breakMinutes - $currentBreak);
    }

    /** @return array<string, scalar|null> */
    public function snapshot(): array
    {
        $format = 'Y-m-d\TH:i:sP';

        return [
            'work_date' => $this->workDate->toString(),
            'started_at' => $this->startedAt->format($format),
            'ended_at' => $this->endedAt?->format($format),
            'break_minutes' => $this->breakMinutes,
            'break_started_at' => $this->breakStartedAt?->format($format),
            'mode' => $this->mode->value,
            'source' => $this->source->value,
            'status' => $this->status->value,
            'note' => $this->note,
        ];
    }

    private static function minutesBetween(DateTimeImmutable $from, DateTimeImmutable $to): int
    {
        return intdiv($to->getTimestamp() - $from->getTimestamp(), TimeLimits::SECONDS_PER_MINUTE);
    }

    private static function assertValidRange(DateTimeImmutable $start, DateTimeImmutable $end, int $breakMinutes): void
    {
        if ($end <= $start) {
            throw new InvalidTimeRangeException('La hora de fin debe ser posterior a la de inicio.');
        }
        if ($breakMinutes < 0 || $breakMinutes > self::minutesBetween($start, $end)) {
            throw new InvalidTimeRangeException('La pausa no puede ser negativa ni más larga que la jornada.');
        }
    }

    /** @param array<string, mixed> $changes */
    private function copy(array $changes): self
    {
        $values = $changes + [
            'id' => $this->id, 'workDate' => $this->workDate, 'startedAt' => $this->startedAt,
            'endedAt' => $this->endedAt, 'breakMinutes' => $this->breakMinutes,
            'breakStartedAt' => $this->breakStartedAt, 'mode' => $this->mode, 'status' => $this->status,
        ];

        return new self(
            $values['id'],
            $this->userId,
            $values['workDate'],
            $values['startedAt'],
            $values['endedAt'],
            $values['breakMinutes'],
            $values['breakStartedAt'],
            $values['mode'],
            $this->source,
            $values['status'],
            $this->note,
        );
    }
}
