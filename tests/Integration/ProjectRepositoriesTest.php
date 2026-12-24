<?php

declare(strict_types=1);

namespace LaCochera\Tests\Integration;

use LaCochera\Identity\Domain\Relationship;
use LaCochera\Identity\Domain\Role;
use LaCochera\Identity\Domain\UserProfile;
use LaCochera\Projects\Domain\Allocation;
use LaCochera\Projects\Domain\Project;
use LaCochera\Projects\Domain\Service;
use LaCochera\Projects\Infrastructure\PdoAllocationRepository;
use LaCochera\Projects\Infrastructure\PdoProjectRepository;
use LaCochera\Projects\Infrastructure\PdoServiceRepository;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Tests\Support\DatabaseTestCase;

final class ProjectRepositoriesTest extends DatabaseTestCase
{
    private int $userId;
    private PdoProjectRepository $projects;
    private PdoServiceRepository $services;
    private PdoAllocationRepository $allocations;

    protected function setUp(): void
    {
        parent::setUp();
        $this->projects = new PdoProjectRepository($this->pdo);
        $this->services = new PdoServiceRepository($this->pdo);
        $this->allocations = new PdoAllocationRepository($this->pdo);
        $this->userId = $this->userRepository()->create('lc.test', new UserProfile(
            'Test Persona',
            'test@example.test',
            Role::Employee,
            Relationship::Employment,
            true,
            40.0,
            [1, 2, 3, 4, 5],
            null,
            null,
            30.0,
            true,
            2500,
        ));
    }

    public function testSeedLoadsProjectsAndServices(): void
    {
        $names = array_map(static fn (Project $p): string => $p->name, $this->projects->all());
        foreach (['La Cochera', 'Mibo Almería', 'Wow Printer', 'Footy', 'Grupo Tracatá', 'Búcaros', 'Galo Sport', 'Athletes Fitness Zone', 'Copi Sur', 'Amparo Montoya Abogados', 'Chanío Perfumes'] as $expected) {
            self::assertContains($expected, $names);
        }
        $serviceNames = array_map(static fn (Service $s): string => $s->name, $this->services->all());
        self::assertContains('SEO', $serviceNames);
        self::assertContains('Redes sociales', $serviceNames);
        $cochera = array_values(array_filter($this->projects->all(), static fn (Project $p): bool => $p->name === 'La Cochera'))[0];
        self::assertTrue($cochera->internal);
    }

    public function testHourlyCostIsPersistedOnTheUser(): void
    {
        self::assertSame(2500, $this->userRepository()->get($this->userId)->hourlyCostCents);
    }

    public function testAllocationRoundTripAndAggregates(): void
    {
        $project = $this->projects->all()[0];
        $service = $this->services->all()[0];
        $id = $this->allocations->add(
            new Allocation(0, $this->userId, $project->id, $service->id, LocalDate::fromString('2026-12-22'), 90, true, 'seo'),
            $this->userId,
        );
        $this->allocations->add(
            new Allocation(0, $this->userId, $project->id, $service->id, LocalDate::fromString('2026-12-23'), 30, false, ''),
            $this->userId,
        );

        $stored = $this->allocations->get($id);
        self::assertSame(90, $stored->minutes);
        self::assertTrue($stored->billable);

        $items = $this->allocations->itemsForUser($this->userId, LocalDate::fromString('2026-12-01'), LocalDate::fromString('2026-12-31'));
        self::assertCount(2, $items);
        self::assertSame($project->name, $items[0]->projectName);

        $minutes = $this->allocations->minutesByUser(LocalDate::fromString('2026-12-01'), LocalDate::fromString('2026-12-31'));
        self::assertSame(120, $minutes[$this->userId]);

        $rows = $this->allocations->reportRows(LocalDate::fromString('2026-12-01'), LocalDate::fromString('2026-12-31'));
        self::assertCount(1, $rows);
        self::assertSame(90, $rows[0]->billableMinutes);
        self::assertSame(30, $rows[0]->nonBillableMinutes);
        self::assertSame(5000, $rows[0]->costCents); // 120 min * 25 €/h
        self::assertNull($rows[0]->revenueCents); // sin tarifa en el proyecto

        $this->allocations->update(new Allocation($id, $this->userId, $project->id, $service->id, LocalDate::fromString('2026-12-22'), 45, false, 'editada'), $this->userId);
        self::assertSame(45, $this->allocations->get($id)->minutes);

        $this->allocations->remove($id);
        self::assertSame(1, count($this->allocations->itemsForUser($this->userId, LocalDate::fromString('2026-12-01'), LocalDate::fromString('2026-12-31'))));
    }

    public function testProjectSaveRoundTrip(): void
    {
        $this->projects->save(new Project(0, 'Nuevo Cliente', 'Cliente SL', false, '#123456', 6000, true, 5));
        $all = $this->projects->all();
        $created = array_values(array_filter($all, static fn (Project $p): bool => $p->name === 'Nuevo Cliente'))[0];
        self::assertSame(6000, $created->hourlyRateCents);

        $this->projects->save(new Project($created->id, 'Nuevo Cliente', 'Cliente SL', false, '#123456', 7000, false, 5));
        $reloaded = $this->projects->get($created->id);
        self::assertSame(7000, $reloaded->hourlyRateCents);
        self::assertFalse($reloaded->active);
    }
}
