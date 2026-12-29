<?php

declare(strict_types=1);

namespace LaCochera\Identity\Infrastructure;

use DateTimeImmutable;
use LaCochera\Identity\Domain\AuthTokens;
use LaCochera\Identity\Domain\AuthTokenType;
use LaCochera\Identity\Domain\Exception\InvalidTokenException;
use LaCochera\Shared\Infrastructure\DatabaseTime;
use PDO;

final class PdoAuthTokens implements AuthTokens
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function issue(int $userId, AuthTokenType $type, string $tokenHash, DateTimeImmutable $expiresAt, ?int $createdBy, DateTimeImmutable $now): void
    {
        $this->pdo->prepare('UPDATE auth_tokens SET used_at = ? WHERE user_id = ? AND type = ? AND used_at IS NULL')
            ->execute([DatabaseTime::toDatabase($now), $userId, $type->value]);
        $this->pdo->prepare(
            'INSERT INTO auth_tokens (user_id, type, token_hash, expires_at, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?)'
        )->execute([$userId, $type->value, $tokenHash, DatabaseTime::toDatabase($expiresAt), $createdBy, DatabaseTime::toDatabase($now)]);
    }

    public function assertUsable(string $tokenHash, AuthTokenType $type, DateTimeImmutable $now): void
    {
        $statement = $this->pdo->prepare(
            'SELECT 1 FROM auth_tokens WHERE token_hash = ? AND type = ? AND used_at IS NULL AND expires_at > ?'
        );
        $statement->execute([$tokenHash, $type->value, DatabaseTime::toDatabase($now)]);
        if ($statement->fetchColumn() === false) {
            throw new InvalidTokenException();
        }
    }

    public function consume(string $tokenHash, AuthTokenType $type, DateTimeImmutable $now): int
    {
        $statement = $this->pdo->prepare('SELECT id, user_id FROM auth_tokens WHERE token_hash = ? AND type = ?');
        $statement->execute([$tokenHash, $type->value]);
        $row = $statement->fetch();
        $update = $this->pdo->prepare('UPDATE auth_tokens SET used_at = ? WHERE token_hash = ? AND type = ? AND used_at IS NULL AND expires_at > ?');
        $update->execute([DatabaseTime::toDatabase($now), $tokenHash, $type->value, DatabaseTime::toDatabase($now)]);
        if (!is_array($row) || $update->rowCount() !== 1) {
            throw new InvalidTokenException();
        }

        return (int) $row['user_id'];
    }
}
