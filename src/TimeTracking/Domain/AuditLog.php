<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

/** Insert-only by design: no method updates or deletes a record. */
interface AuditLog
{
    public function append(AuditRecord $record): void;

    /** @return list<AuditRecord> */
    public function forEntry(int $entryId): array;
}
