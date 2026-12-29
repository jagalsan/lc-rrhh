<?php

declare(strict_types=1);

namespace LaCochera\Tests\Integration;

use DateTimeImmutable;
use LaCochera\Shared\Infrastructure\Backup\BackupService;
use LaCochera\Shared\Infrastructure\Backup\DatabaseDumper;
use LaCochera\Tests\Support\DatabaseTestCase;

final class BackupTest extends DatabaseTestCase
{
    private string $directory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir() . '/lc-backup-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        foreach (glob($this->directory . '/*') ?: [] as $file) {
            unlink($file);
        }
        if (is_dir($this->directory)) {
            rmdir($this->directory);
        }
    }

    public function testDumpCanRestoreTheDatabase(): void
    {
        $this->pdo->exec("INSERT INTO users (name, username, email, created_at) VALUES ('Ñandú \\'Q\\'', 'lc.t', 't@example.test', '2027-01-01 00:00:00')");
        $path = (new BackupService(new DatabaseDumper($this->pdo), $this->directory))->run(new DateTimeImmutable('2027-01-02 03:04:05'));
        $sql = (string) gzdecode((string) file_get_contents($path));

        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        $this->pdo->exec('DROP TABLE users');
        $this->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        $this->pdo->exec($sql);

        self::assertSame("Ñandú 'Q'", $this->scalar('SELECT name FROM users'));
        self::assertSame(12, (int) $this->scalar('SELECT COUNT(*) FROM absence_types'));
    }

    public function testOnlyTheLatestFourteenBackupsAreKept(): void
    {
        $service = new BackupService(new DatabaseDumper($this->pdo), $this->directory);
        for ($day = 1; $day <= 16; ++$day) {
            $service->run(new DateTimeImmutable(sprintf('2027-01-%02d 03:00:00', $day)));
        }

        $files = array_map('basename', glob($this->directory . '/*.sql.gz') ?: []);
        sort($files);
        self::assertCount(14, $files);
        self::assertSame('lc-horarios-20270103-030000.sql.gz', $files[0]);
    }
}
