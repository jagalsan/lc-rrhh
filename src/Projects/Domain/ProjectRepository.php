<?php

declare(strict_types=1);

namespace LaCochera\Projects\Domain;

use LaCochera\Projects\Domain\Exception\ProjectNotFoundException;

interface ProjectRepository
{
    /** @throws ProjectNotFoundException */
    public function get(int $id): Project;

    /** @return list<Project> */
    public function all(): array;

    public function save(Project $project): void;
}
