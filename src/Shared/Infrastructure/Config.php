<?php

declare(strict_types=1);

namespace LaCochera\Shared\Infrastructure;

use Dotenv\Dotenv;
use RuntimeException;

final class Config
{
    /** @param array<string, string> $values */
    public function __construct(private readonly array $values)
    {
    }

    public static function load(string $rootDir): self
    {
        Dotenv::createImmutable($rootDir)->safeLoad();
        $values = [];
        foreach ([...$_ENV, ...getenv()] as $key => $value) {
            if (is_string($value)) {
                $values[(string) $key] = $value;
            }
        }

        return new self($values);
    }

    public function get(string $key, string $default = ''): string
    {
        return $this->values[$key] ?? $default;
    }

    public function require(string $key): string
    {
        $value = $this->get($key);
        if ($value === '') {
            throw new RuntimeException("Missing required environment variable {$key}.");
        }

        return $value;
    }

    public function isLocal(): bool
    {
        return $this->get('APP_ENV', 'production') === 'local';
    }
}
