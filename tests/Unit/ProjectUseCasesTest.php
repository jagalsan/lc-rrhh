<?php

declare(strict_types=1);

namespace LaCochera\Tests\Unit;

use DateTimeImmutable;
use LaCochera\Identity\Domain\Role;
use LaCochera\Projects\Application\BuildCapacityReport;
use LaCochera\Projects\Application\BuildProjectReport;
use LaCochera\Projects\Application\ListAllocations;
use LaCochera\Projects\Application\SaveAllocation;
use LaCochera\Projects\Domain\Allocation;
use LaCochera\Projects\Domain\Exception\InvalidAllocationException;
use LaCochera\Projects\Domain\Exception\ProjectNotFoundException;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Domain\NotAuthorizedException;
use LaCochera\Tests\Support\FixedClock;
use LaCochera\Tests\Support\InMemoryAbsences;
use LaCochera\Tests\Support\InMemoryAbsenceTypes;
use LaCochera\Tests\Support\InMemoryAllocations;
use LaCochera\Tests\Support\InMemoryProjects;
use LaCochera\Tests\Support\InMemoryServices;
use LaCochera\Tests\Support\InMemoryUserDirectory;
use PHPUnit\Framework\TestCase;

final class ProjectUseCasesTest extends TestCase
{
    private InMemoryUserDirectory $users;
    private InMemoryProjects $projects;
    private InMemoryServices $services;
    private InMemoryAllocations $allocations;
    private SaveAllocation $save;
    private FixedClock $clock;

    protected function setUp(): void
    {
        $this->users = new InMemoryUserDirectory();
        $this->projects = new InMemoryProjects();
        $this->services = new InMemoryServices();
        $this->allocations = new InMemoryAllocations();
        $this->clock = new FixedClock(new DateTimeImmutable('2026-12-24 12:00:00'));
        $this->save = new SaveAllocation($this->allocations, $this->projects, $this->services, $this->clock);
        $this->projects->addFixture(10, 'Wow Printer');
        $this->projects->addFixture(11, 'Archivado', false);
        $this->services->addFixture(20, 'SEO');
        $this->services->addFixture(21, 'Servicio archivado', false);
    }

    private function allocation(int $userId = 2, int $id = 0, string $date = '2026-12-23', int $minutes = 90, int $projectId = 10, int $serviceId = 20): Allocation
    {
        return new Allocation($id, $userId, $projectId, $serviceId, LocalDate::fromString($date), $minutes, true, 'nota');
    }

    public function testEmployeeImputesOwnHours(): void
    {
        $employee = $this->users->add(2, 'Chenoa');
        $this->save->execute($employee, $this->allocation());

        self::assertSame(1, $this->allocations->count());
        self::assertSame(90, $this->allocations->get(1)->minutes);
    }

    public function testEmployeeCannotImputeForSomeoneElse(): void
    {
        $employee = $this->users->add(2, 'Chenoa');

        $this->expectException(NotAuthorizedException::class);
        $this->save->execute($employee, $this->allocation(userId: 3));
    }

    public function testAdminCanImputeForSomeoneElse(): void
    {
        $admin = $this->users->add(1, 'Alberto', Role::Admin);
        $this->save->execute($admin, $this->allocation(userId: 2));

        self::assertSame(1, $this->allocations->count());
    }

    public function testRejectsFutureDatesAndOutOfRangeMinutes(): void
    {
        $employee = $this->users->add(2, 'Chenoa');

        try {
            $this->save->execute($employee, $this->allocation(date: '2026-12-25'));
            self::fail('Future date should fail');
        } catch (InvalidAllocationException) {
        }
        try {
            $this->save->execute($employee, $this->allocation(minutes: 5));
            self::fail('Too few minutes should fail');
        } catch (InvalidAllocationException) {
        }
        try {
            $this->save->execute($employee, $this->allocation(minutes: 800));
            self::fail('Too many minutes should fail');
        } catch (InvalidAllocationException) {
        }
        self::assertSame(0, $this->allocations->count());
    }

    public function testRejectsArchivedProjectAndServiceAndUnknownIds(): void
    {
        $employee = $this->users->add(2, 'Chenoa');

        $this->expectException(InvalidAllocationException::class);
        $this->save->execute($employee, $this->allocation(projectId: 11));
    }

    public function testRejectsArchivedService(): void
    {
        $employee = $this->users->add(2, 'Chenoa');

        $this->expectException(InvalidAllocationException::class);
        $this->save->execute($employee, $this->allocation(serviceId: 21));
    }

    public function testUnknownProjectBubblesNotFound(): void
    {
        $employee = $this->users->add(2, 'Chenoa');

        $this->expectException(ProjectNotFoundException::class);
        $this->save->execute($employee, $this->allocation(projectId: 99));
    }

    public function testEmployeeCannotReassignAnAllocationToSomeoneElse(): void
    {
        $employee = $this->users->add(2, 'Chenoa');
        $this->save->execute($employee, $this->allocation());

        $this->expectException(NotAuthorizedException::class);
        $this->save->execute($employee, $this->allocation(userId: 3, id: 1));
    }

    public function testAdminCannotChangeTheOwnerOfAnAllocation(): void
    {
        $admin = $this->users->add(1, 'Alberto', Role::Admin);
        $employee = $this->users->add(2, 'Chenoa');
        $this->save->execute($employee, $this->allocation());

        $this->expectException(InvalidAllocationException::class);
        $this->save->execute($admin, $this->allocation(userId: 3, id: 1));
    }

    public function testEmployeeCannotDeleteAnothersAllocation(): void
    {
        $employee = $this->users->add(2, 'Chenoa');
        $other = $this->users->add(3, 'Bruno');
        $this->save->execute($other, $this->allocation(userId: 3));

        $this->expectException(NotAuthorizedException::class);
        $this->save->remove($employee, 1);
    }

    public function testListingOwnAllocationsSplitsBillableAndNonBillable(): void
    {
        $employee = $this->users->add(2, 'Chenoa');
        $list = new ListAllocations($this->allocations);
        $this->allocations->add(new Allocation(0, 2, 10, 20, LocalDate::fromString('2026-12-22'), 60, true, ''), 2);
        $this->allocations->add(new Allocation(0, 2, 10, 20, LocalDate::fromString('2026-12-23'), 30, false, ''), 2);
        $this->allocations->add(new Allocation(0, 9, 10, 20, LocalDate::fromString('2026-12-23'), 45, true, ''), 9);

        $data = $list->execute($employee, 2, LocalDate::fromString('2026-12-21'), LocalDate::fromString('2026-12-27'));

        self::assertCount(2, $data['items']);
        self::assertSame(60, $data['billableMinutes']);
        self::assertSame(30, $data['nonBillableMinutes']);
    }

    public function testListingOthersNeedsAdmin(): void
    {
        $employee = $this->users->add(2, 'Chenoa');
        $list = new ListAllocations($this->allocations);

        $this->expectException(NotAuthorizedException::class);
        $list->execute($employee, 9, LocalDate::fromString('2026-12-21'), LocalDate::fromString('2026-12-27'));
    }

    public function testProjectReportIsAdminOnly(): void
    {
        $employee = $this->users->add(2, 'Chenoa');
        $report = new BuildProjectReport($this->allocations, $this->projects);

        $this->expectException(NotAuthorizedException::class);
        $report->execute($employee, LocalDate::fromString('2026-12-01'), LocalDate::fromString('2026-12-31'));
    }

    public function testCapacityCountsExpectedAllocatedAndAbsentDays(): void
    {
        $admin = $this->users->add(1, 'Alberto', Role::Admin);
        $this->users->add(2, 'Chenoa');
        $absences = new InMemoryAbsences(new InMemoryAbsenceTypes());
        $this->allocations->add(new Allocation(0, 2, 10, 20, LocalDate::fromString('2026-12-22'), 480, true, ''), 2);
        $capacity = new BuildCapacityReport($this->users, $this->allocations, $absences);

        $rows = $capacity->execute($admin, LocalDate::fromString('2026-12-21'), LocalDate::fromString('2026-12-27'));

        self::assertCount(2, $rows);
        self::assertSame(40 * 60, $rows[1]->expectedMinutes);
        self::assertSame(480, $rows[1]->allocatedMinutes);
        self::assertSame(0.0, $rows[1]->absenceDays);
        self::assertFalse($rows[1]->isOverloaded());
    }

    public function testCapacityIsAdminOnly(): void
    {
        $employee = $this->users->add(2, 'Chenoa');
        $capacity = new BuildCapacityReport($this->users, $this->allocations, new InMemoryAbsences(new InMemoryAbsenceTypes()));

        $this->expectException(NotAuthorizedException::class);
        $capacity->execute($employee, LocalDate::fromString('2026-12-21'), LocalDate::fromString('2026-12-27'));
    }
}
