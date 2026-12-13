<?php

declare(strict_types=1);

use LaCochera\Shared\Infrastructure\Backup\BackupService;
use LaCochera\Shared\Infrastructure\Backup\DatabaseDumper;
use LaCochera\Shared\Infrastructure\Config;
use LaCochera\Shared\Infrastructure\DatabaseConnection;
use LaCochera\Shared\Infrastructure\SystemClock;

$rootDir = dirname(__DIR__);
require $rootDir . '/vendor/autoload.php';

date_default_timezone_set(SystemClock::TIMEZONE);

try {
    $config = Config::load($rootDir);
    $directory = $config->get('BACKUP_DIR', $rootDir . '/storage/backups');
    $path = (new BackupService(new DatabaseDumper(DatabaseConnection::create($config)), $directory))->run((new SystemClock())->now());
} catch (Throwable $error) {
    fwrite(STDERR, 'Backup failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}

echo 'Backup written: ' . basename($path) . PHP_EOL;
