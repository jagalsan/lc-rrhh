<?php

declare(strict_types=1);

namespace LaCochera\Shared\Infrastructure;

use PDO;

final class DatabaseConnection
{
    public static function create(Config $config): PDO
    {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $config->require('DB_HOST'),
            $config->get('DB_PORT', '3306'),
            $config->require('DB_NAME'),
        );

        return new PDO($dsn, $config->require('DB_USER'), $config->get('DB_PASS'), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '+00:00'",
        ]);
    }
}
