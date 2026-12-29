<?php

declare(strict_types=1);

namespace LaCochera\Projects\Application;

use LaCochera\Identity\Domain\User;
use LaCochera\Projects\Domain\Allocation;
use LaCochera\Projects\Domain\AllocationRepository;
use LaCochera\Projects\Domain\Exception\InvalidAllocationException;
use LaCochera\Projects\Domain\ProjectRepository;
use LaCochera\Projects\Domain\ServiceRepository;
use LaCochera\Shared\Domain\Clock;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Domain\NotAuthorizedException;

final class SaveAllocation
{
    public const MIN_MINUTES = 15;
    public const MAX_MINUTES = 720;
    private const MAX_NOTE_LENGTH = 500;

    public function __construct(
        private readonly AllocationRepository $allocations,
        private readonly ProjectRepository $projects,
        private readonly ServiceRepository $services,
        private readonly Clock $clock,
    ) {
    }

    public function execute(User $actor, Allocation $allocation): void
    {
        $this->assertCanTouch($actor, $allocation);
        $this->assertValid($allocation);
        if (!$this->projects->get($allocation->projectId)->active) {
            throw new InvalidAllocationException('Ese proyecto está archivado.');
        }
        if (!$this->services->get($allocation->serviceId)->active) {
            throw new InvalidAllocationException('Ese servicio está archivado.');
        }
        if ($allocation->id === 0) {
            $this->allocations->add($allocation, $actor->id);
        } else {
            $existing = $this->allocations->get($allocation->id);
            if ($existing->userId !== $allocation->userId) {
                throw new InvalidAllocationException('No se puede cambiar la persona de una imputación.');
            }
            $this->allocations->update($allocation, $actor->id);
        }
    }

    public function remove(User $actor, int $id): void
    {
        $this->assertCanTouch($actor, $this->allocations->get($id));
        $this->allocations->remove($id);
    }

    private function assertCanTouch(User $actor, Allocation $allocation): void
    {
        if (!$actor->isAdmin() && $allocation->userId !== $actor->id) {
            throw new NotAuthorizedException('Solo puedes tocar tus propias imputaciones.');
        }
    }

    private function assertValid(Allocation $allocation): void
    {
        if ($allocation->minutes < self::MIN_MINUTES || $allocation->minutes > self::MAX_MINUTES) {
            throw new InvalidAllocationException('La duración debe estar entre ' . self::MIN_MINUTES . ' minutos y ' . (int) (self::MAX_MINUTES / 60) . ' horas.');
        }
        if ($allocation->date->isAfter(LocalDate::of($this->clock->now()))) {
            throw new InvalidAllocationException('No puedes imputar horas en el futuro.');
        }
        if (mb_strlen($allocation->note) > self::MAX_NOTE_LENGTH) {
            throw new InvalidAllocationException('La nota es demasiado larga.');
        }
    }
}
