<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Application;

use LaCochera\Identity\Domain\User;
use LaCochera\Identity\Domain\UserRepository;
use LaCochera\Shared\Domain\NotAuthorizedException;
use LaCochera\TimeTracking\Domain\AuditLog;
use LaCochera\TimeTracking\Domain\AuditRecord;
use LaCochera\TimeTracking\Domain\CorrectionRepository;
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
        private readonly UserRepository $users,
        private readonly CorrectionRepository $corrections,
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

    /** @return array{entry: TimeEntry, history: list<AuditRecord>, authors: array<int, string>, correctionPending: bool} */
    public function history(User $viewer, int $entryId): array
    {
        $entry = $this->entries->get($entryId);
        if ($entry->userId !== $viewer->id && !$viewer->isAdmin()) {
            throw new NotAuthorizedException();
        }

        $history = $this->audit->forEntry($entryId);
        $authors = [];
        foreach ($history as $line) {
            $authors[$line->changedBy] ??= $this->users->get($line->changedBy)->name;
        }

        return [
            'entry' => $entry,
            'history' => $history,
            'authors' => $authors,
            'correctionPending' => $this->corrections->hasPendingForEntry($entryId),
        ];
    }
}
