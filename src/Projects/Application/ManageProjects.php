<?php

declare(strict_types=1);

namespace LaCochera\Projects\Application;

use LaCochera\Identity\Domain\User;
use LaCochera\Projects\Domain\Exception\InvalidProjectException;
use LaCochera\Projects\Domain\Project;
use LaCochera\Projects\Domain\ProjectRepository;

final class ManageProjects
{
    private const COLOR_PATTERN = '/^#[0-9a-fA-F]{6}$/';
    private const MAX_RATE_CENTS = 100000000;

    public function __construct(private readonly ProjectRepository $projects)
    {
    }

    /** @return list<Project> */
    public function list(User $admin): array
    {
        $admin->assertAdmin();

        return $this->projects->all();
    }

    /** @return list<Project> active projects, for the imputation form */
    public function active(): array
    {
        return array_values(array_filter($this->projects->all(), static fn (Project $p): bool => $p->active));
    }

    public function save(User $admin, Project $project): void
    {
        $admin->assertAdmin();
        if (trim($project->name) === '') {
            throw new InvalidProjectException('El proyecto necesita un nombre.');
        }
        if (preg_match(self::COLOR_PATTERN, $project->color) !== 1) {
            throw new InvalidProjectException('El color debe tener el formato #RRGGBB.');
        }
        if ($project->hourlyRateCents !== null && ($project->hourlyRateCents < 0 || $project->hourlyRateCents > self::MAX_RATE_CENTS)) {
            throw new InvalidProjectException('La tarifa por hora no es válida.');
        }
        $this->projects->save($project);
    }
}
