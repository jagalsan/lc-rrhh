<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Application;

use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\NotAuthorizedException;
use LaCochera\TimeTracking\Domain\AuditLog;
use LaCochera\TimeTracking\Domain\AuditRecord;
use LaCochera\TimeTracking\Domain\TimeEntry;
use LaCochera\TimeTracking\Domain\TimeEntryQueries;
use LaCochera\TimeTracking\Domain\TimeEntryRepository;

final class ReviewTimeEntries
{
    public const PAGE_SIZE = 20;

    public function __construct(
        private readonly TimeEntryRepository $entries,
        private readonly TimeEntryQueries $queries,
        private readonly AuditLog $audit,
    ) {
    }

    /** @return list<TimeEntry> */
    public function pending(User $admin): array
    {
        $admin->assertAdmin();

        return $this->queries->pendingApproval();
    }

    /** @return array{entries: list<TimeEntry>, total: int} */
    public function ownRecord(User $person, int $page): array
    {
        return [
            'entries' => $this->queries->pageForUser($person->id, self::PAGE_SIZE, max(0, $page - 1) * self::PAGE_SIZE),
            'total' => $this->queries->countForUser($person->id),
        ];
    }

    /** @return array{entry: TimeEntry, history: list<AuditRecord>} */
    public function history(User $viewer, int $entryId): array
    {
        $entry = $this->entries->get($entryId);
        if ($entry->userId !== $viewer->id && !$viewer->isAdmin()) {
            throw new NotAuthorizedException();
        }

        return ['entry' => $entry, 'history' => $this->audit->forEntry($entryId)];
    }
}
