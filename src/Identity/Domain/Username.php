<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain;

final class Username
{
    private const PREFIX = 'lc.';

    public static function fromName(string $name): string
    {
        $ascii = (string) iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', mb_strtolower(explode(' ', trim($name))[0]));
        $slug = preg_replace('/[^a-z0-9]+/', '', $ascii);

        return self::PREFIX . $slug;
    }

    public static function isWellFormed(string $username): bool
    {
        return preg_match('/^' . preg_quote(self::PREFIX, '/') . '[a-z0-9]+$/', $username) === 1;
    }
}
