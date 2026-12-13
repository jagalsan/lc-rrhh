<?php

declare(strict_types=1);

use LaCochera\Bootstrap\Application;
use LaCochera\Bootstrap\Kernel;
use LaCochera\Shared\Infrastructure\Config;
use LaCochera\Shared\Infrastructure\SystemClock;
use LaCochera\Shared\Presentation\Http\Request;

$rootDir = dirname(__DIR__);
require $rootDir . '/vendor/autoload.php';

date_default_timezone_set(SystemClock::TIMEZONE);

$config = Config::load($rootDir);
$request = Request::fromGlobals($_SERVER, $_POST, $_GET);
(new Kernel(new Application($rootDir, $config)))->handle($request)->send();
