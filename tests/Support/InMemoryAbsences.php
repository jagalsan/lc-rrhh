<?php

declare(strict_types=1);

namespace LaCochera\Tests\Support;

use LaCochera\Absences\Domain\Absence;
use LaCochera\Absences\Domain\AbsenceListItem;
use LaCochera\Absences\Domain\AbsenceNotifier;
use LaCochera\Absences\Domain\AbsenceQueries;
use LaCochera\Absences\Domain\AbsenceRepository;
use LaCochera\Absences\Domain\AbsenceStatus;
use LaCochera\Absences\Domain\DateRange;
use LaCochera\Absences\Domain\Exception\AbsenceNotFoundException;
use LaCochera\Shared\Domain\LocalDate;

final class InMemoryAbsences implements AbsenceRepository, AbsenceQueries, AbsenceNotifier
{
    public function __construct(private readonly InMemoryAbsenceTypes $types)
    {
    }

    /** @var array<int, Absence> */
    public array $absences = [];
    /** @var list<string> */
    public array $notifications = [];

    public function get(int $id): Absence
    {
        return $this->absences[$id] ?? throw new AbsenceNotFoundException();
    }

    public function add(Absence $absence): Absence
    {
        $saved = $absence->withId(count($this->absences) + 1);

        return $this->absences[$saved->id] = $saved;
    }

    public function save(Absence $absence): void
    {
        $this->absences[$absence->id] = $absence;
    }

    public function activeOverlapping(int $userId, DateRange $range): bool
    {
        foreach ($this->absences as $absence) {
            if ($absence->userId === $userId && $absence->isActive() && $absence->range->overlaps($range)) {
                return true;
            }
        }

        return false;
    }

    public function daysInYear(int $userId, int $typeId, int $year, AbsenceStatus $status): float
    {
        return array_sum(array_map(
            static fn (Absence $a): float => $a->userId === $userId && $a->typeId === $typeId && $a->status === $status && $a->range->start->year() === $year ? $a->days : 0.0,
            $this->absences,
        ));
    }

    public function awaitingDecision(): array
    {
        return $this->items(static fn (Absence $a): bool => $a->isPending() || $a->hasCancellationRequest());
    }

    public function forUser(int $userId, int $year): array
    {
        return $this->items(static fn (Absence $a): bool => $a->userId === $userId && $a->range->start->year() === $year);
    }

    public function forYear(int $year): array
    {
        return $this->items(static fn (Absence $a): bool => $a->range->start->year() === $year);
    }

    public function approvedForUsers(array $userIds, LocalDate $from, LocalDate $to): array
    {
        return array_values(array_filter($this->absences, static fn (Absence $a): bool => in_array($a->userId, $userIds, true) && $a->status === AbsenceStatus::Approved && $a->range->overlaps(new DateRange($from, $to))));
    }

    public function overlappingOthers(int $exceptUserId, DateRange $range): array
    {
        return $this->items(static fn (Absence $a): bool => $a->userId !== $exceptUserId && $a->isActive() && $a->range->overlaps($range));
    }

    public function requested(Absence $absence): void
    {
        $this->notifications[] = "requested:{$absence->id}";
    }

    public function cancellationRequested(Absence $absence): void
    {
        $this->notifications[] = "cancellation:{$absence->id}";
    }

    public function decided(Absence $absence): void
    {
        $this->notifications[] = "decided:{$absence->id}";
    }

    /**
     * @param callable(Absence): bool $filter
     *
     * @return list<AbsenceListItem>
     */
    private function items(callable $filter): array
    {
        $items = [];
        foreach ($this->absences as $absence) {
            if ($filter($absence)) {
                $items[] = new AbsenceListItem($absence, 'Persona ' . $absence->userId, $this->types->get($absence->typeId));
            }
        }

        return $items;
    }
}
