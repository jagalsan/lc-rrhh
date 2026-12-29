<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Application;

use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\Clock;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Domain\NotAuthorizedException;
use LaCochera\TimeTracking\Domain\AuditAction;
use LaCochera\TimeTracking\Domain\AuditLog;
use LaCochera\TimeTracking\Domain\AuditRecord;
use LaCochera\TimeTracking\Domain\CorrectionRepository;
use LaCochera\TimeTracking\Domain\CorrectionRequest;
use LaCochera\TimeTracking\Domain\EntryMode;
use LaCochera\TimeTracking\Domain\Exception\CorrectionAlreadyRequestedException;
use LaCochera\TimeTracking\Domain\Exception\InvalidTimeRangeException;
use LaCochera\TimeTracking\Domain\Exception\ReasonRequiredException;
use LaCochera\TimeTracking\Domain\TimeEntryRepository;

/** Employees propose a correction of their own entry; nothing changes until an admin approves it. */
final class CorrectionRequests
{
    public function __construct(
        private readonly TimeEntryRepository $entries,
        private readonly CorrectionRepository $corrections,
        private readonly AuditedEntryWriter $writer,
        private readonly AuditLog $audit,
        private readonly Clock $clock,
    ) {
    }

    public function request(User $person, int $entryId, LocalDate $date, string $startTime, string $endTime, int $breakMinutes, EntryMode $mode, string $reason): CorrectionRequest
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new ReasonRequiredException();
        }
        $entry = $this->entries->get($entryId);
        if ($entry->userId !== $person->id) {
            throw new NotAuthorizedException();
        }
        if ($entry->isOpen() && $endTime === '') {
            // A forgotten clock-out must be closed with the real end time; leaving it open again fixes nothing.
            throw new InvalidTimeRangeException('La jornada sigue abierta: indica la hora real de salida para cerrarla.');
        }
        if ($this->corrections->hasPendingForEntry($entryId)) {
            throw new CorrectionAlreadyRequestedException();
        }
        $now = $this->clock->now();
        $zone = $now->getTimezone();
        $start = $date->atTime($startTime, $zone);
        $end = $endTime === '' ? null : $date->atTime($endTime, $zone);
        $entry->amend($start, $end, $breakMinutes, $mode);

        return $this->corrections->add(new CorrectionRequest(0, $entryId, $person->id, $now, $start, $end, $breakMinutes, $mode, $reason));
    }

    public function approve(User $admin, int $correctionId, string $note): void
    {
        $admin->assertAdmin();
        $request = $this->corrections->get($correctionId);
        $decided = $request->decided(true);
        $entry = $this->entries->get($request->entryId);
        $amended = $entry->amend($request->proposedStart, $request->proposedEnd, $request->proposedBreakMinutes, $request->proposedMode);
        $now = $this->clock->now();
        $reason = $request->reason . (trim($note) === '' ? '' : ' · Nota del admin: ' . trim($note));

        $this->writer->update($entry, $amended, AuditAction::Correct, $admin->id, $reason, $now);
        $this->corrections->recordDecision($decided, $admin->id, $now, trim($note));
    }

    public function reject(User $admin, int $correctionId, string $note): void
    {
        $admin->assertAdmin();
        if (trim($note) === '') {
            throw new ReasonRequiredException('Indica el motivo del rechazo.');
        }
        $request = $this->corrections->get($correctionId);
        $decided = $request->decided(false);
        $snapshot = $this->entries->get($request->entryId)->snapshot();
        $now = $this->clock->now();

        $this->audit->append(new AuditRecord($request->entryId, $admin->id, $now, AuditAction::CorrectionRejected, $snapshot, $snapshot, trim($note)));
        $this->corrections->recordDecision($decided, $admin->id, $now, trim($note));
    }

    /** @return list<CorrectionRequest> */
    public function pending(User $admin): array
    {
        $admin->assertAdmin();

        return $this->corrections->pending();
    }
}
