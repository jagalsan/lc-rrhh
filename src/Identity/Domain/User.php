<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain;

use DateTimeImmutable;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Domain\NotAuthorizedException;

final class User
{
    /** @param list<int> $workdays */
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $username,
        public readonly string $email,
        public readonly ?string $passwordHash,
        public readonly bool $mustChangePassword,
        public readonly bool $tracksTime,
        public readonly Role $role,
        public readonly Relationship $relationship,
        public readonly bool $active,
        public readonly int $sessionVersion,
        public readonly ?LocalDate $startDate = null,
        public readonly ?LocalDate $endDate = null,
        public readonly float $weeklyHours = 40.0,
        public readonly array $workdays = [1, 2, 3, 4, 5],
        public readonly float $vacationDaysPerYear = 30.0,
        public readonly ?DateTimeImmutable $privacyAcceptedAt = null,
        public readonly ?int $hourlyCostCents = null,
    ) {
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function canLogIn(): bool
    {
        return $this->active && $this->passwordHash !== null;
    }

    public function holdsSession(int $sessionVersion): bool
    {
        return $this->active && $this->sessionVersion === $sessionVersion;
    }

    public function assertAdmin(): void
    {
        if (!$this->isAdmin()) {
            throw new NotAuthorizedException();
        }
    }

    public function schedule(): WorkSchedule
    {
        return new WorkSchedule($this->weeklyHours, $this->workdays, $this->startDate, $this->endDate);
    }

    public function hasAcceptedPrivacyNotice(): bool
    {
        return $this->privacyAcceptedAt !== null;
    }
}
