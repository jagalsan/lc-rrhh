<?php

declare(strict_types=1);

namespace LaCochera\Projects\Domain;

use LaCochera\Projects\Domain\Exception\ServiceNotFoundException;

interface ServiceRepository
{
    /** @throws ServiceNotFoundException */
    public function get(int $id): Service;

    /** @return list<Service> */
    public function all(): array;

    public function save(Service $service): void;
}
