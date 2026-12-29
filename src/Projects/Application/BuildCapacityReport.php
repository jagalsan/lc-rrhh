<?php

declare(strict_types=1);

namespace LaCochera\Projects\Application;

use LaCochera\Absences\Domain\AbsenceQueries;
use LaCochera\Identity\Domain\User;
use LaCochera\Identity\Domain\UserAdministration;
use LaCochera\Projects\Domain\AllocationRepository;
use LaCochera\Projects\Domain\CapacityRow;
use LaCochera\Shared\Domain\LocalDate;

/** Who is off or already loaded in a week, to plan deliveries. Admin only. */
final class BuildCapacityReport
{
    public function __construct(
        private readonly UserAdministration $users,
        private readonly AllocationRepository $allocations,
        private readonly AbsenceQueries $absenceQueries,
    ) {
    }

    /** @return list<CapacityRow> */
    public function execute(User $admin, LocalDate $from, LocalDate $to): array
    {
        $admin->assertAdmin();
        $people = array_values(array_filter($this->users->all(), static fn (User $u): bool => $u->active));
        $allocated = $this->allocations->minutesByUser($from, $to);
        $absentDays = $this->absenceDays($people, $from, $to);
        $rows = [];
        foreach ($people as $person) {
            $expected = 0;
            foreach ($from->through($to) as $day) {
                if ($person->schedule()->isWorkday($day)) {
                    $expected += $person->schedule()->minutesPerWorkday();
                }
            }
            $rows[] = new CapacityRow(
                $person->id,
                $person->name,
                $expected,
                $allocated[$person->id] ?? 0,
                $absentDays[$person->id] ?? 0.0,
            );
        }

        return $rows;
    }

    /**
     * @param list<User> $people
     *
     * @return array<int, float>
     */
    private function absenceDays(array $people, LocalDate $from, LocalDate $to): array
    {
        $ids = array_map(static fn (User $u): int => $u->id, $people);
        $days = array_fill_keys($ids, 0.0);
        foreach ($this->absenceQueries->approvedForUsers($ids, $from, $to) as $absence) {
            foreach ($from->through($to) as $day) {
                if ($absence->range->contains($day) && $day->isoWeekday() <= 5) {
                    $days[$absence->userId] += 1.0;
                }
            }
        }

        return $days;
    }
}
