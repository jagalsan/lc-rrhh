<?php

declare(strict_types=1);

namespace LaCochera\Projects\Infrastructure;

use LaCochera\Projects\Domain\Exception\ProjectNotFoundException;
use LaCochera\Projects\Domain\Project;
use LaCochera\Projects\Domain\ProjectRepository;
use PDO;

final class PdoProjectRepository implements ProjectRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function get(int $id): Project
    {
        $statement = $this->pdo->prepare('SELECT * FROM projects WHERE id = ?');
        $statement->execute([$id]);
        $row = $statement->fetch();
        if (!is_array($row)) {
            throw new ProjectNotFoundException();
        }

        return $this->hydrate($row);
    }

    public function all(): array
    {
        $rows = $this->pdo->query('SELECT * FROM projects ORDER BY active DESC, sort_order, name');

        return array_values(array_map($this->hydrate(...), $rows === false ? [] : $rows->fetchAll()));
    }

    public function save(Project $project): void
    {
        if ($project->id === 0) {
            $this->pdo->prepare(
                'INSERT INTO projects (name, client_name, internal, color, hourly_rate_cents, monthly_fee_cents, active, sort_order, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())'
            )->execute([
                $project->name, $project->clientName, (int) $project->internal, $project->color,
                $project->hourlyRateCents, $project->monthlyFeeCents, (int) $project->active, $project->sortOrder,
            ]);

            return;
        }
        $this->pdo->prepare(
            'UPDATE projects SET name = ?, client_name = ?, internal = ?, color = ?, hourly_rate_cents = ?, monthly_fee_cents = ?, active = ?, sort_order = ?
             WHERE id = ?'
        )->execute([
            $project->name, $project->clientName, (int) $project->internal, $project->color,
            $project->hourlyRateCents, $project->monthlyFeeCents, (int) $project->active, $project->sortOrder, $project->id,
        ]);
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): Project
    {
        return new Project(
            (int) $row['id'],
            (string) $row['name'],
            (string) $row['client_name'],
            (bool) $row['internal'],
            (string) $row['color'],
            $row['hourly_rate_cents'] === null ? null : (int) $row['hourly_rate_cents'],
            (bool) $row['active'],
            (int) $row['sort_order'],
            $row['monthly_fee_cents'] === null ? null : (int) $row['monthly_fee_cents'],
        );
    }
}
