<?php

declare(strict_types=1);

namespace LaCochera\Bootstrap;

use LaCochera\Identity\Application\ChangePassword;
use LaCochera\Identity\Application\LogIn;
use LaCochera\Identity\Infrastructure\InitialUsersSeeder;
use LaCochera\Identity\Infrastructure\NativePasswordHasher;
use LaCochera\Identity\Infrastructure\PdoLoginAttemptLog;
use LaCochera\Identity\Infrastructure\PdoUserRepository;
use LaCochera\Identity\Presentation\AuthController;
use LaCochera\Identity\Presentation\SessionAuthenticator;
use LaCochera\Shared\Infrastructure\Config;
use LaCochera\Shared\Infrastructure\DatabaseConnection;
use LaCochera\Shared\Infrastructure\Migration\MigrationRunner;
use LaCochera\Shared\Infrastructure\SystemClock;
use LaCochera\Shared\Presentation\HomeController;
use LaCochera\Shared\Presentation\Http\Csrf;
use LaCochera\Shared\Presentation\Http\Session;
use LaCochera\Shared\Presentation\Http\View;
use LaCochera\Shared\Presentation\MigrateController;
use PDO;

/** Composition root: the only place that knows which implementation backs each interface. */
final class Application
{
    private readonly PDO $pdo;
    private readonly SystemClock $clock;
    private readonly NativePasswordHasher $hasher;
    private readonly PdoUserRepository $users;
    private readonly Session $session;
    private readonly Csrf $csrf;
    private readonly View $view;
    private readonly SessionAuthenticator $authenticator;

    public function __construct(private readonly string $rootDir, private readonly Config $config)
    {
        $this->pdo = DatabaseConnection::create($config);
        $this->clock = new SystemClock();
        $this->hasher = new NativePasswordHasher();
        $this->users = new PdoUserRepository($this->pdo, $this->clock);
        $this->session = new Session();
        $this->csrf = new Csrf($this->session);
        $this->view = new View($rootDir . '/templates', $this->csrf, $this->session);
        $this->authenticator = new SessionAuthenticator($this->session, $this->users);
    }

    public function config(): Config
    {
        return $this->config;
    }

    public function session(): Session
    {
        return $this->session;
    }

    public function csrf(): Csrf
    {
        return $this->csrf;
    }

    public function authenticator(): SessionAuthenticator
    {
        return $this->authenticator;
    }

    public function migrationRunner(): MigrationRunner
    {
        return new MigrationRunner($this->pdo, $this->rootDir . '/database/migrations', $this->rootDir . '/database/seed.sql');
    }

    public function initialUsersSeeder(): InitialUsersSeeder
    {
        return new InitialUsersSeeder($this->pdo, $this->hasher, $this->clock, $this->config);
    }

    public function authController(): AuthController
    {
        return new AuthController(
            new LogIn($this->users, $this->hasher, new PdoLoginAttemptLog($this->pdo), $this->clock),
            new ChangePassword($this->users, $this->users, $this->hasher),
            $this->authenticator,
            $this->session,
            $this->view,
        );
    }

    public function homeController(): HomeController
    {
        return new HomeController($this->view);
    }

    public function migrateController(): MigrateController
    {
        $seeder = $this->initialUsersSeeder();

        return new MigrateController(
            $this->migrationRunner(),
            static function (?string $initialPassword) use ($seeder): void {
                $seeder->seed($initialPassword);
            },
            $this->config->get('MIGRATE_TOKEN'),
        );
    }
}
