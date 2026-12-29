<?php

declare(strict_types=1);

namespace LaCochera\Shared\Presentation\Http;

final class Request
{
    /**
     * @param array<string, mixed> $post
     * @param array<string, mixed> $query
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $post,
        public readonly array $query,
        public readonly string $ip,
        public readonly bool $secure,
        private readonly ?string $headerToken = null,
    ) {
    }

    /**
     * @param array<string, mixed> $server
     * @param array<string, mixed> $post
     * @param array<string, mixed> $query
     */
    public static function fromGlobals(array $server, array $post, array $query): self
    {
        $path = parse_url((string) ($server['REQUEST_URI'] ?? '/'), PHP_URL_PATH);

        return new self(
            strtoupper((string) ($server['REQUEST_METHOD'] ?? 'GET')),
            is_string($path) && $path !== '' ? $path : '/',
            $post,
            $query,
            (string) ($server['REMOTE_ADDR'] ?? ''),
            ($server['HTTPS'] ?? 'off') !== 'off',
            isset($server['HTTP_X_MIGRATE_TOKEN']) ? (string) $server['HTTP_X_MIGRATE_TOKEN'] : null,
        );
    }

    public function input(string $key): string
    {
        $value = $this->post[$key] ?? '';

        return is_string($value) ? $value : '';
    }

    public function query(string $key): string
    {
        $value = $this->query[$key] ?? '';

        return is_string($value) ? $value : '';
    }

    public function queryInt(string $key): ?int
    {
        $value = $this->query($key);

        return ctype_digit($value) ? (int) $value : null;
    }

    public function inputInt(string $key): ?int
    {
        $value = $this->input($key);

        return ctype_digit($value) ? (int) $value : null;
    }

    /** @return list<string> */
    public function inputList(string $key): array
    {
        $value = $this->post[$key] ?? [];

        return is_array($value) ? array_values(array_filter($value, 'is_string')) : [];
    }

    /** @return array<string, string> only the scalar fields, to repopulate a form after an error */
    public function textFields(): array
    {
        return array_filter($this->post, 'is_string');
    }

    public function migrateToken(): string
    {
        return $this->headerToken ?? '';
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }
}
