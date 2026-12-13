<?php

declare(strict_types=1);

namespace LaCochera\Tests\Unit;

use LaCochera\Identity\Application\ListUsers;
use LaCochera\Identity\Application\SaveUser;
use LaCochera\Identity\Domain\Exception\InvalidUserDataException;
use LaCochera\Identity\Domain\Relationship;
use LaCochera\Identity\Domain\Role;
use LaCochera\Identity\Domain\Username;
use LaCochera\Identity\Domain\UserProfile;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Domain\NotAuthorizedException;
use LaCochera\Tests\Support\InMemoryUserDirectory;
use PHPUnit\Framework\TestCase;

final class IdentityAdministrationTest extends TestCase
{
    private InMemoryUserDirectory $directory;
    private SaveUser $save;

    protected function setUp(): void
    {
        $this->directory = new InMemoryUserDirectory();
        $this->directory->add(1, 'Alberto', Role::Admin, false);
        $this->save = new SaveUser($this->directory);
    }

    /** @param list<int> $workdays */
    private function profile(string $name = 'Lucía Pérez', string $email = 'lucia@example.test', Role $role = Role::Employee, bool $active = true, array $workdays = [1, 2, 3, 4, 5], float $hours = 40.0): UserProfile
    {
        return new UserProfile($name, $email, $role, Relationship::Employment, true, $hours, $workdays, LocalDate::fromString('2027-02-01'), null, 30.0, $active);
    }

    public function testUsernamesAreDerivedWithoutAccentsOrSpaces(): void
    {
        self::assertSame('lc.lucia', Username::fromName('Lucía'));
        self::assertSame('lc.maria', Username::fromName(' María José '));
        self::assertTrue(Username::isWellFormed('lc.chenoa'));
        self::assertFalse(Username::isWellFormed('chenoa'));
        self::assertFalse(Username::isWellFormed('lc.Che noa'));
    }

    public function testAdminCreatesAPersonWithAGeneratedUsername(): void
    {
        $id = $this->save->create($this->directory->get(1), $this->profile(), '');

        self::assertSame('lc.lucia', $this->directory->get($id)->username);
        self::assertNull($this->directory->get($id)->passwordHash);
    }

    public function testEmployeesCannotManagePeople(): void
    {
        $employee = $this->directory->add(2, 'Chenoa');

        $this->expectException(NotAuthorizedException::class);
        $this->save->create($employee, $this->profile(), '');
    }

    /** @return array<string, array{string, string, list<int>, float}> */
    public static function invalidData(): array
    {
        return [
            'blank name' => [' ', 'a@example.test', [1], 40.0],
            'bad email' => ['Ana', 'not-an-email', [1], 40.0],
            'no workdays' => ['Ana', 'a@example.test', [], 40.0],
            'weekday out of range' => ['Ana', 'a@example.test', [8], 40.0],
            'too many hours' => ['Ana', 'a@example.test', [1], 80.0],
        ];
    }

    /** @param list<int> $workdays */
    #[\PHPUnit\Framework\Attributes\DataProvider('invalidData')]
    public function testInvalidDataIsRejected(string $name, string $email, array $workdays, float $hours): void
    {
        $this->expectException(InvalidUserDataException::class);
        $this->save->create($this->directory->get(1), $this->profile($name, $email, Role::Employee, true, $workdays, $hours), '');
    }

    public function testDuplicateEmailsAndUsernamesAreRejected(): void
    {
        $this->expectException(InvalidUserDataException::class);
        $this->save->create($this->directory->get(1), $this->profile('Otro', 'alberto@example.test'), 'lc.otro');
    }

    public function testTheLastActiveAdminCannotBeDeactivatedOrDemoted(): void
    {
        $this->expectException(InvalidUserDataException::class);
        $this->save->update($this->directory->get(1), 1, $this->profile('Alberto', 'alberto@example.test', Role::Employee));
    }

    public function testAnAdminCanBeDemotedWhenAnotherRemains(): void
    {
        $this->directory->add(3, 'Bruno', Role::Admin);

        $this->save->update($this->directory->get(1), 1, $this->profile('Alberto', 'alberto@example.test', Role::Employee, false));

        self::assertFalse($this->directory->get(1)->active);
    }

    public function testTeamListsOnlyActivePeople(): void
    {
        $this->directory->add(2, 'Baja', Role::Employee, true, false);

        self::assertCount(1, (new ListUsers($this->directory))->team());
        self::assertCount(2, (new ListUsers($this->directory))->all($this->directory->get(1)));
    }
}
