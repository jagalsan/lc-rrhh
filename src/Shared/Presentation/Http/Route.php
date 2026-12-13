<?php

declare(strict_types=1);

namespace LaCochera\Shared\Presentation\Http;

use Closure;
use LaCochera\Identity\Domain\User;
use LogicException;

final class Route
{
    /** @param Closure(Request, ?User): Response $handler */
    private function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly Access $access,
        public readonly Closure $handler,
    ) {
    }

    /** @param Closure(Request): Response $handler */
    public static function guest(string $method, string $path, Closure $handler): self
    {
        return new self($method, $path, Access::Public, static fn (Request $request): Response => $handler($request));
    }

    /** @param Closure(Request, User): Response $handler */
    public static function signedIn(string $method, string $path, Access $access, Closure $handler): self
    {
        return new self(
            $method,
            $path,
            $access,
            static fn (Request $request, ?User $user): Response => $handler(
                $request,
                $user ?? throw new LogicException('Protected route reached without a user.'),
            ),
        );
    }
}
