<?php

declare(strict_types=1);

namespace LaCochera\Tests\EndToEnd;

use DateTimeImmutable;
use LaCochera\Identity\Infrastructure\InitialUsersSeeder;
use LaCochera\Identity\Infrastructure\NativePasswordHasher;
use LaCochera\Tests\Support\Browser;
use LaCochera\Tests\Support\DatabaseTestCase;
use LaCochera\Tests\Support\FixedClock;

final class WebFlowTest extends DatabaseTestCase
{
    private const PASSWORD = 'integration-test-password';
    private const NEW_PASSWORD = 'a-completely-new-password';

    /** @var resource|null */
    private $server;
    private string $baseUrl = '';

    protected function setUp(): void
    {
        parent::setUp();
        if (!extension_loaded('curl')) {
            self::markTestSkipped('ext-curl is required.');
        }
        (new InitialUsersSeeder($this->pdo, new NativePasswordHasher(), new FixedClock(new DateTimeImmutable('2027-01-01')), $this->config))->seed();
        $hash = (new NativePasswordHasher())->hash(self::PASSWORD);
        $this->pdo->prepare("UPDATE users SET password_hash = ?, privacy_accepted_at = '2027-01-01 00:00:00' WHERE username = 'lc.chenoa'")->execute([$hash]);
        $this->startServer();
    }

    protected function tearDown(): void
    {
        if (is_resource($this->server)) {
            proc_terminate($this->server);
            proc_close($this->server);
        }
    }

    private function startServer(): void
    {
        $port = random_int(20000, 40000);
        $environment = [...getenv(), 'APP_ENV' => 'local', 'DB_NAME' => $this->config->get('DB_NAME'), 'MIGRATE_TOKEN' => '', 'APP_URL' => "http://127.0.0.1:{$port}"];
        $process = proc_open(
            [PHP_BINARY, '-S', "127.0.0.1:{$port}", '-t', self::ROOT . '/public'],
            [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
            null,
            $environment,
        );
        $this->server = $process === false ? null : $process;
        $this->baseUrl = "http://127.0.0.1:{$port}";
        for ($attempt = 0; $attempt < 50; ++$attempt) {
            if (@fsockopen('127.0.0.1', $port) !== false) {
                return;
            }
            usleep(100000);
        }
        self::fail('The test server did not start.');
    }

    private function logIn(string $username, string $password): Browser
    {
        $browser = new Browser($this->baseUrl);
        $browser->submit('/login', '/login', ['username' => $username, 'password' => $password]);

        return $browser;
    }

    public function testLoginForcedPasswordChangePrivacyNoticeAndClocking(): void
    {
        $browser = $this->logIn('lc.alberto', self::PASSWORD);
        self::assertSame('/password/change', $browser->path);

        $browser->submit('/password/change', '/password/change', ['current_password' => self::PASSWORD, 'new_password' => self::NEW_PASSWORD, 'confirmation' => self::NEW_PASSWORD]);
        self::assertSame('/privacy', $browser->path);

        $browser->submit('/privacy', '/privacy');
        self::assertSame('/', $browser->path);
        self::assertTrue($browser->sees('Fichar entrada'));

        $browser->submit('/', '/clock/in', ['mode' => 'remote']);
        self::assertTrue($browser->sees('Fichar salida'));
        $browser->submit('/', '/clock/out');
        self::assertTrue($browser->sees('Fichar entrada'));

        self::assertSame(2, (int) $this->scalar('SELECT COUNT(*) FROM time_entry_audit'));
        self::assertSame('closed', $this->scalar('SELECT status FROM time_entries'));
    }

    public function testPeopleWithoutAPasswordCannotEnterAndThereIsNoRegistration(): void
    {
        $browser = $this->logIn('lc.bruno', self::PASSWORD);
        self::assertSame('/login', $browser->path);
        self::assertTrue($browser->sees('Usuario o contraseña incorrectos'));

        self::assertSame(404, $browser->get('/register')->status);
        self::assertSame(404, $browser->get('/signup')->status);
    }

    public function testVacationRequestIsApprovedByAnAdminAndAppearsInTheCalendarOfEveryone(): void
    {
        $this->pdo->exec("UPDATE users SET must_change_password = 0, privacy_accepted_at = '2027-01-01 00:00:00' WHERE username = 'lc.alberto'");
        $employee = $this->logIn('lc.chenoa', self::PASSWORD);
        $employee->submit('/absences/new', '/absences', ['type_id' => '1', 'start' => '2027-08-10', 'end' => '2027-08-20', 'reason' => 'Playa']);
        self::assertSame('/absences', $employee->path);
        self::assertTrue($employee->sees('Solicitud enviada'));

        $employee->get('/calendar/events?start=2027-08-01T00:00:00&end=2027-09-01T00:00:00');
        self::assertStringContainsString('is-pending', $employee->body);
        self::assertSame(403, $employee->get('/admin/requests')->status);

        $admin = $this->logIn('lc.alberto', self::PASSWORD);
        $admin->submit('/admin/requests', '/admin/absences/decide', ['id' => '1', 'decision' => 'approve', 'note' => 'Disfruta']);
        self::assertTrue($admin->sees('Hecho'));

        $employee->get('/calendar/events?start=2027-08-01T00:00:00&end=2027-09-01T00:00:00');
        self::assertStringContainsString('Chenoa · Vacaciones', $employee->body);
        self::assertStringNotContainsString('is-pending', $employee->body);
        self::assertSame('approved', $this->scalar('SELECT status FROM absences'));
        self::assertGreaterThan(0, (int) $this->scalar('SELECT decided_by FROM absences'));
    }

    public function testStateChangingRequestsWithoutACsrfTokenAreRejected(): void
    {
        $browser = $this->logIn('lc.chenoa', self::PASSWORD);

        self::assertSame(419, $browser->post('/clock/in', ['mode' => 'office'])->status);
        self::assertSame(0, (int) $this->scalar('SELECT COUNT(*) FROM time_entries'));
    }
}
