<?php

declare(strict_types=1);

namespace LaCochera\Tests\Integration;

use DateTimeImmutable;
use DateTimeZone;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Infrastructure\PdoTransaction;
use LaCochera\Tests\Support\DatabaseTestCase;
use LaCochera\TimeTracking\Application\AuditedEntryWriter;
use LaCochera\TimeTracking\Domain\AuditAction;
use LaCochera\TimeTracking\Domain\AuditLog;
use LaCochera\TimeTracking\Domain\AuditRecord;
use LaCochera\TimeTracking\Domain\EntryMode;
use LaCochera\TimeTracking\Domain\Exception\NoOpenEntryException;
use LaCochera\TimeTracking\Domain\TimeEntry;
use LaCochera\TimeTracking\Infrastructure\PdoAuditLog;
use LaCochera\TimeTracking\Infrastructure\PdoTimeEntryRepository;
use RuntimeException;

final class TimeTrackingRepositoriesTest extends DatabaseTestCase
{
    private function at(string $dateTime): DateTimeImmutable
    {
        return new DateTimeImmutable($dateTime, new DateTimeZone('Europe/Madrid'));
    }

    private function userId(): int
    {
        $this->pdo->exec("INSERT INTO users (name, username, email, created_at) VALUES ('T', 'lc.t', 't@example.test', '2027-01-01 00:00:00')");

        return (int) $this->pdo->lastInsertId();
    }

    public function testEntriesRoundTripWithTimesStoredInUtc(): void
    {
        $userId = $this->userId();
        $repository = new PdoTimeEntryRepository($this->pdo);
        $saved = $repository->add(TimeEntry::clockIn($userId, $this->at('2027-07-01 09:00'), EntryMode::Remote));

        $stored = $this->scalar('SELECT started_at FROM time_entries');
        self::assertSame('2027-07-01 07:00:00', $stored);
        $loaded = $repository->get($saved->id);
        self::assertSame('2027-07-01 09:00', $loaded->startedAt->format('Y-m-d H:i'));
        self::assertTrue($repository->hasOpenEntry($userId));

        $repository->save($loaded->clockOut($this->at('2027-07-01 17:00')));
        self::assertFalse($repository->hasOpenEntry($userId));
        $this->expectException(NoOpenEntryException::class);
        $repository->findOpenForUser($userId);
    }

    public function testQueriesFilterByDateAndDetectOverlaps(): void
    {
        $userId = $this->userId();
        $repository = new PdoTimeEntryRepository($this->pdo);
        $repository->add(TimeEntry::manual($userId, $this->at('2027-03-01 09:00'), $this->at('2027-03-01 17:00'), 0, EntryMode::Office, 'x'));

        self::assertCount(1, $repository->betweenDates([$userId], LocalDate::fromString('2027-03-01'), LocalDate::fromString('2027-03-01')));
        self::assertCount(0, $repository->betweenDates([$userId], LocalDate::fromString('2027-03-02'), LocalDate::fromString('2027-03-05')));
        self::assertCount(1, $repository->pendingApproval());
        self::assertTrue($repository->overlaps($userId, $this->at('2027-03-01 16:00'), $this->at('2027-03-01 18:00')));
        self::assertFalse($repository->overlaps($userId, $this->at('2027-03-01 17:00'), $this->at('2027-03-01 18:00')));
    }

    public function testAuditLinesAreStoredAndReadBackInOrder(): void
    {
        $userId = $this->userId();
        $repository = new PdoTimeEntryRepository($this->pdo);
        $audit = new PdoAuditLog($this->pdo);
        $writer = new AuditedEntryWriter($repository, $audit, new PdoTransaction($this->pdo));
        $entry = $writer->create(TimeEntry::clockIn($userId, $this->at('2027-03-01 09:00'), EntryMode::Office), AuditAction::ClockIn, $userId, 'Entrada', $this->at('2027-03-01 09:00'));
        $writer->update($entry, $entry->clockOut($this->at('2027-03-01 17:00')), AuditAction::ClockOut, $userId, 'Salida', $this->at('2027-03-01 17:00'));

        $lines = $audit->forEntry($entry->id);

        self::assertSame([AuditAction::ClockIn, AuditAction::ClockOut], array_map(static fn (AuditRecord $r): AuditAction => $r->action, $lines));
        self::assertNull($lines[0]->old);
        self::assertSame('open', $lines[1]->old['status'] ?? null);
        self::assertSame('closed', $lines[1]->new['status'] ?? null);
    }

    public function testAFailedAuditWriteRollsBackTheEntryChange(): void
    {
        $userId = $this->userId();
        $repository = new PdoTimeEntryRepository($this->pdo);
        $failingAudit = new class () implements AuditLog {
            public function append(AuditRecord $record): void
            {
                throw new RuntimeException('audit unavailable');
            }

            public function forEntry(int $entryId): array
            {
                return [];
            }
        };
        $writer = new AuditedEntryWriter($repository, $failingAudit, new PdoTransaction($this->pdo));

        try {
            $writer->create(TimeEntry::clockIn($userId, $this->at('2027-03-01 09:00'), EntryMode::Office), AuditAction::ClockIn, $userId, 'x', $this->at('2027-03-01 09:00'));
            self::fail('Expected failure');
        } catch (RuntimeException) {
        }

        self::assertSame(0, $this->rowCount('time_entries'));
    }
}
