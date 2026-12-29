<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Application;

use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\Clock;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Domain\NotAuthorizedException;
use LaCochera\TimeTracking\Domain\AuditAction;
use LaCochera\TimeTracking\Domain\CorrectionRepository;
use LaCochera\TimeTracking\Domain\EntryMode;
use LaCochera\TimeTracking\Domain\Exception\CorrectionAlreadyRequestedException;
use LaCochera\TimeTracking\Domain\Exception\FutureWorkdayException;
use LaCochera\TimeTracking\Domain\Exception\InvalidTimeRangeException;
use LaCochera\TimeTracking\Domain\Exception\OverlappingTimeEntryException;
use LaCochera\TimeTracking\Domain\Exception\ReasonRequiredException;
use LaCochera\TimeTracking\Domain\TimeEntry;
use LaCochera\TimeTracking\Domain\TimeEntryRepository;

/**
 * Weekly grid editor: create a missing day or fix an existing entry directly.
 * Edits apply at once but are written through the audit log; the law requires
 * traceability of every change, which the audit record guarantees.
 */
final class SaveWeekEntry
{
    public function __construct(
        private readonly TimeEntryRepository $entries,
        private readonly CorrectionRepository $corrections,
        private readonly AuditedEntryWriter $writer,
        private readonly Clock $clock,
    ) {
    }

    /**
     * @throws ReasonRequiredException
     * @throws FutureWorkdayException
     * @throws InvalidTimeRangeException
     * @throws OverlappingTimeEntryException
     * @throws CorrectionAlreadyRequestedException
     * @throws NotAuthorizedException
     */
    public function execute(
        User $person,
        ?int $entryId,
        LocalDate $date,
        string $startTime,
        string $endTime,
        int $breakMinutes,
        EntryMode $mode,
        bool $incidence,
        string $reason,
    ): TimeEntry {
        $reason = trim($reason);
        $now = $this->clock->now();
        $zone = $now->getTimezone();
        if ($date->isAfter(LocalDate::of($now))) {
            throw new FutureWorkdayException();
        }
        if ($startTime === '' || $endTime === '') {
            throw new InvalidTimeRangeException('Indica la hora de inicio y la de fin.');
        }
        $start = $date->atTime($startTime, $zone);
        $end = $date->atTime($endTime, $zone);
        if ($end > $now) {
            throw new FutureWorkdayException();
        }

        if ($entryId === null) {
            $entry = TimeEntry::manual($person->id, $start, $end, $breakMinutes, $mode, $reason);
            if ($this->entries->overlaps($person->id, $start, $end)) {
                throw new OverlappingTimeEntryException();
            }

            return $this->writer->create($entry, AuditAction::ManualCreate, $person->id, $reason !== '' ? $reason : 'Alta desde la vista semanal', $now);
        }

        $entry = $this->entries->get($entryId);
        if ($entry->userId !== $person->id && !$person->isAdmin()) {
            throw new NotAuthorizedException();
        }
        if (!$incidence) {
            throw new ReasonRequiredException('Para modificar un fichaje existente marca la casilla de incidencia.');
        }
        if ($reason === '') {
            throw new ReasonRequiredException('Explica el motivo de la incidencia.');
        }
        if ($this->corrections->hasPendingForEntry($entryId)) {
            throw new CorrectionAlreadyRequestedException();
        }
        $amended = $entry->amend($start, $end, $breakMinutes, $mode);
        if ($this->entries->overlaps($entry->userId, $start, $end, $entry->id)) {
            throw new OverlappingTimeEntryException();
        }

        return $this->writer->update($entry, $amended, AuditAction::Correct, $person->id, $reason, $now);
    }
}
