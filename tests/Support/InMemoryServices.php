<?php

declare(strict_types=1);

namespace LaCochera\Tests\Support;

use LaCochera\Projects\Domain\Exception\ServiceNotFoundException;
use LaCochera\Projects\Domain\Service;
use LaCochera\Projects\Domain\ServiceRepository;

final class InMemoryServices implements ServiceRepository
{
    /** @var array<int, Service> */
    private array $services = [];

    public function addFixture(int $id, string $name, bool $active = true): Service
    {
        return $this->services[$id] = new Service($id, $name, $active);
    }

    public function get(int $id): Service
    {
        return $this->services[$id] ?? throw new ServiceNotFoundException();
    }

    /** @return list<Service> */
    public function all(): array
    {
        return array_values($this->services);
    }

    public function save(Service $service): void
    {
        $this->services[$service->id === 0 ? count($this->services) + 1 : $service->id] = $service;
    }
}
