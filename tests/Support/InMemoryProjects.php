<?php

declare(strict_types=1);

namespace LaCochera\Tests\Support;

use LaCochera\Projects\Domain\Exception\ProjectNotFoundException;
use LaCochera\Projects\Domain\Project;
use LaCochera\Projects\Domain\ProjectRepository;

final class InMemoryProjects implements ProjectRepository
{
    /** @var array<int, Project> */
    private array $projects = [];

    public function addFixture(int $id, string $name, bool $active = true, ?int $rateCents = null, bool $internal = false): Project
    {
        return $this->projects[$id] = new Project($id, $name, $name, $internal, '#FF3D00', $rateCents, $active);
    }

    public function get(int $id): Project
    {
        return $this->projects[$id] ?? throw new ProjectNotFoundException();
    }

    /** @return list<Project> */
    public function all(): array
    {
        return array_values($this->projects);
    }

    public function save(Project $project): void
    {
        $this->projects[$project->id === 0 ? count($this->projects) + 1 : $project->id] = $project;
    }
}
