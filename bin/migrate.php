<?php

declare(strict_types=1);

use LaCochera\Bootstrap\Application;
use LaCochera\Shared\Infrastructure\Config;
use LaCochera\Shared\Infrastructure\SystemClock;

$rootDir = dirname(__DIR__);
require $rootDir . '/vendor/autoload.php';

date_default_timezone_set(SystemClock::TIMEZONE);

try {
    $app = new Application($rootDir, Config::load($rootDir));
    $applied = $app->migrationRunner()->run();
    $app->initialUsersSeeder()->seed();
} catch (Throwable $error) {
    fwrite(STDERR, 'Migration failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}

echo 'Applied: ' . ($applied === [] ? 'nothing to do' : implode(', ', $applied)) . PHP_EOL;
