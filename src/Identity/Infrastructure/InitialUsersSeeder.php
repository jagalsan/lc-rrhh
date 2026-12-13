<?php

declare(strict_types=1);

namespace LaCochera\Identity\Infrastructure;

use LaCochera\Identity\Domain\PasswordHasher;
use LaCochera\Identity\Domain\PasswordPolicy;
use LaCochera\Identity\Domain\Relationship;
use LaCochera\Identity\Domain\Role;
use LaCochera\Shared\Domain\Clock;
use LaCochera\Shared\Infrastructure\Config;
use LaCochera\Shared\Infrastructure\DatabaseTime;
use PDO;
use RuntimeException;

final class InitialUsersSeeder
{
    public const INITIAL_PASSWORD_VARIABLE = 'ADMIN_INITIAL_PASSWORD';
    private const PLACEHOLDER_EMAIL_DOMAIN = 'pendiente.invalid';

    /** @var list<array{name: string, username: string, role: Role, relationship: Relationship, tracksTime: bool}> */
    private const USERS = [
        ['name' => 'Alberto', 'username' => 'lc.alberto', 'role' => Role::Admin, 'relationship' => Relationship::Partner, 'tracksTime' => false],
        ['name' => 'Bruno', 'username' => 'lc.bruno', 'role' => Role::Admin, 'relationship' => Relationship::Partner, 'tracksTime' => false],
        ['name' => 'Elena', 'username' => 'lc.elena', 'role' => Role::Admin, 'relationship' => Relationship::Partner, 'tracksTime' => false],
        ['name' => 'Chenoa', 'username' => 'lc.chenoa', 'role' => Role::Employee, 'relationship' => Relationship::Employment, 'tracksTime' => true],
    ];

    public function __construct(
        private readonly PDO $pdo,
        private readonly PasswordHasher $hasher,
        private readonly Clock $clock,
        private readonly Config $config,
    ) {
    }

    /** @param string|null $initialPassword overrides the environment value, used when migrating over HTTP */
    public function seed(?string $initialPassword = null): void
    {
        foreach (self::USERS as $user) {
            if ($this->exists($user['username'])) {
                continue;
            }
            $this->insert($user, $initialPassword);
        }
    }

    /** @param array{name: string, username: string, role: Role, relationship: Relationship, tracksTime: bool} $user */
    private function insert(array $user, ?string $initialPassword): void
    {
        $hash = $user['username'] === 'lc.alberto' ? $this->hasher->hash($this->initialPassword($initialPassword)) : null;
        $emailVariable = 'INITIAL_EMAIL_' . strtoupper($user['name']);
        $email = $this->config->get($emailVariable, $user['username'] . '@' . self::PLACEHOLDER_EMAIL_DOMAIN);

        $this->pdo->prepare(
            'INSERT INTO users (name, username, email, password_hash, must_change_password, tracks_time, role, relationship, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $user['name'],
            $user['username'],
            $email,
            $hash,
            (int) ($hash !== null),
            (int) $user['tracksTime'],
            $user['role']->value,
            $user['relationship']->value,
            DatabaseTime::toDatabase($this->clock->now()),
        ]);
    }

    private function initialPassword(?string $override): string
    {
        $password = $override !== null && $override !== '' ? $override : $this->config->get(self::INITIAL_PASSWORD_VARIABLE);
        if ($password === '') {
            throw new RuntimeException(
                'Falta el secreto ' . self::INITIAL_PASSWORD_VARIABLE . ': defínelo en .env (local) o en GitHub Secrets antes de migrar.'
            );
        }
        PasswordPolicy::assertAcceptable($password);

        return $password;
    }

    private function exists(string $username): bool
    {
        $statement = $this->pdo->prepare('SELECT 1 FROM users WHERE username = ?');
        $statement->execute([$username]);

        return $statement->fetchColumn() !== false;
    }
}
