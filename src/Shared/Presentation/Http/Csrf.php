<?php

declare(strict_types=1);

namespace LaCochera\Shared\Presentation\Http;

final class Csrf
{
    public const FIELD = '_csrf';
    private const SESSION_KEY = 'csrf_token';
    private const TOKEN_BYTES = 32;

    public function __construct(private readonly Session $session)
    {
    }

    public function token(): string
    {
        $token = $this->session->get(self::SESSION_KEY);
        if (!is_string($token)) {
            $token = bin2hex(random_bytes(self::TOKEN_BYTES));
            $this->session->set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    public function isValid(string $submitted): bool
    {
        return hash_equals($this->token(), $submitted);
    }
}
