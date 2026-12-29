<?php

declare(strict_types=1);

namespace LaCochera\Projects\Infrastructure;

use LaCochera\Projects\Domain\Exception\ServiceNotFoundException;
use LaCochera\Projects\Domain\Service;
use LaCochera\Projects\Domain\ServiceRepository;
use PDO;

final class PdoServiceRepository implements ServiceRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function get(int $id): Service
    {
        $statement = $this->pdo->prepare('SELECT * FROM services WHERE id = ?');
        $statement->execute([$id]);
        $row = $statement->fetch();
        if (!is_array($row)) {
            throw new ServiceNotFoundException();
        }

        return $this->hydrate($row);
    }

    public function all(): array
    {
        $rows = $this->pdo->query('SELECT * FROM services ORDER BY active DESC, sort_order, name');

        return array_values(array_map($this->hydrate(...), $rows === false ? [] : $rows->fetchAll()));
    }

    public function save(Service $service): void
    {
        if ($service->id === 0) {
            $this->pdo->prepare('INSERT INTO services (name, active, sort_order) VALUES (?, ?, ?)')
                ->execute([$service->name, (int) $service->active, $service->sortOrder]);

            return;
        }
        $this->pdo->prepare('UPDATE services SET name = ?, active = ?, sort_order = ? WHERE id = ?')
            ->execute([$service->name, (int) $service->active, $service->sortOrder, $service->id]);
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): Service
    {
        return new Service((int) $row['id'], (string) $row['name'], (bool) $row['active'], (int) $row['sort_order']);
    }
}
