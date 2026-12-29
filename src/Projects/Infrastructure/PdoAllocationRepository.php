<?php

declare(strict_types=1);

namespace LaCochera\Projects\Infrastructure;

use LaCochera\Projects\Domain\Allocation;
use LaCochera\Projects\Domain\AllocationItem;
use LaCochera\Projects\Domain\AllocationRepository;
use LaCochera\Projects\Domain\Exception\AllocationNotFoundException;
use LaCochera\Projects\Domain\ProjectReportRow;
use LaCochera\Shared\Domain\LocalDate;
use PDO;

final class PdoAllocationRepository implements AllocationRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function get(int $id): Allocation
    {
        $statement = $this->pdo->prepare('SELECT * FROM time_allocations WHERE id = ?');
        $statement->execute([$id]);
        $row = $statement->fetch();
        if (!is_array($row)) {
            throw new AllocationNotFoundException();
        }

        return $this->hydrate($row);
    }

    public function add(Allocation $allocation, int $createdBy): int
    {
        $this->pdo->prepare(
            'INSERT INTO time_allocations (user_id, project_id, service_id, work_date, minutes, billable, note, created_by, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())'
        )->execute([
            $allocation->userId, $allocation->projectId, $allocation->serviceId, $allocation->date->toString(),
            $allocation->minutes, (int) $allocation->billable, $allocation->note, $createdBy,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function update(Allocation $allocation, int $updatedBy): void
    {
        $this->pdo->prepare(
            'UPDATE time_allocations SET project_id = ?, service_id = ?, work_date = ?, minutes = ?, billable = ?, note = ?,
                updated_by = ?, updated_at = UTC_TIMESTAMP()
             WHERE id = ?'
        )->execute([
            $allocation->projectId, $allocation->serviceId, $allocation->date->toString(), $allocation->minutes,
            (int) $allocation->billable, $allocation->note, $updatedBy, $allocation->id,
        ]);
    }

    public function remove(int $id): void
    {
        $this->pdo->prepare('DELETE FROM time_allocations WHERE id = ?')->execute([$id]);
    }

    public function itemsForUser(int $userId, LocalDate $from, LocalDate $to): array
    {
        $statement = $this->pdo->prepare(
            'SELECT a.*, u.name AS user_name, p.name AS project_name, p.color AS project_color, s.name AS service_name
             FROM time_allocations a
             JOIN users u ON u.id = a.user_id
             JOIN projects p ON p.id = a.project_id
             JOIN services s ON s.id = a.service_id
             WHERE a.user_id = ? AND a.work_date BETWEEN ? AND ?
             ORDER BY a.work_date DESC, a.id DESC'
        );
        $statement->execute([$userId, $from->toString(), $to->toString()]);

        return array_values(array_map(fn (array $row): AllocationItem => new AllocationItem(
            $this->hydrate($row),
            (string) $row['user_name'],
            (string) $row['project_name'],
            (string) $row['service_name'],
            (string) $row['project_color'],
        ), $statement->fetchAll()));
    }

    public function reportRows(LocalDate $from, LocalDate $to): array
    {
        $statement = $this->pdo->prepare(
            'SELECT a.project_id, p.name AS project_name, s.name AS service_name,
                SUM(IF(a.billable = 1, a.minutes, 0)) AS billable_minutes,
                SUM(IF(a.billable = 0, a.minutes, 0)) AS non_billable_minutes,
                SUM(IF(u.hourly_cost_cents IS NULL, 0, a.minutes * u.hourly_cost_cents / 60)) AS cost_cents,
                MIN(u.hourly_cost_cents IS NOT NULL) AS all_have_cost,
                SUM(IF(p.hourly_rate_cents IS NULL OR a.billable = 0, 0, a.minutes * p.hourly_rate_cents / 60)) AS revenue_cents,
                MIN(p.hourly_rate_cents) AS rate
             FROM time_allocations a
             JOIN users u ON u.id = a.user_id
             JOIN projects p ON p.id = a.project_id
             JOIN services s ON s.id = a.service_id
             WHERE a.work_date BETWEEN ? AND ?
             GROUP BY a.project_id, p.name, s.name
             ORDER BY p.name, s.name'
        );
        $statement->execute([$from->toString(), $to->toString()]);

        return array_values(array_map(fn (array $row): ProjectReportRow => new ProjectReportRow(
            (int) $row['project_id'],
            (string) $row['project_name'],
            (string) $row['service_name'],
            (int) $row['billable_minutes'],
            (int) $row['non_billable_minutes'],
            (bool) $row['all_have_cost'] ? (int) round((float) $row['cost_cents']) : null,
            $row['rate'] === null ? null : (int) round((float) $row['revenue_cents']),
        ), $statement->fetchAll()));
    }

    public function minutesByUser(LocalDate $from, LocalDate $to): array
    {
        $statement = $this->pdo->prepare(
            'SELECT user_id, SUM(minutes) AS total FROM time_allocations
             WHERE work_date BETWEEN ? AND ? GROUP BY user_id'
        );
        $statement->execute([$from->toString(), $to->toString()]);
        $minutes = [];
        foreach ($statement->fetchAll() as $row) {
            $minutes[(int) $row['user_id']] = (int) $row['total'];
        }

        return $minutes;
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): Allocation
    {
        return new Allocation(
            (int) $row['id'],
            (int) $row['user_id'],
            (int) $row['project_id'],
            (int) $row['service_id'],
            LocalDate::fromString((string) $row['work_date']),
            (int) $row['minutes'],
            (bool) $row['billable'],
            (string) $row['note'],
        );
    }
}
