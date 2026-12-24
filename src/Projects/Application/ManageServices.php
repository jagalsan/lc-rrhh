<?php

declare(strict_types=1);

namespace LaCochera\Projects\Application;

use LaCochera\Identity\Domain\User;
use LaCochera\Projects\Domain\Exception\InvalidProjectException;
use LaCochera\Projects\Domain\Service;
use LaCochera\Projects\Domain\ServiceRepository;

final class ManageServices
{
    public function __construct(private readonly ServiceRepository $services)
    {
    }

    /** @return list<Service> */
    public function list(User $admin): array
    {
        $admin->assertAdmin();

        return $this->services->all();
    }

    /** @return list<Service> active services, for the imputation form */
    public function active(): array
    {
        return array_values(array_filter($this->services->all(), static fn (Service $s): bool => $s->active));
    }

    public function save(User $admin, Service $service): void
    {
        $admin->assertAdmin();
        if (trim($service->name) === '') {
            throw new InvalidProjectException('El servicio necesita un nombre.');
        }
        $this->services->save($service);
    }
}
