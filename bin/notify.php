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
    $created = $app->notificationChecks()->run();
} catch (Throwable $error) {
    fwrite(STDERR, 'Notification checks failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}

echo 'Notifications created: ' . $created . PHP_EOL;
