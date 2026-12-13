<?php

declare(strict_types=1);

namespace LaCochera\Shared\Infrastructure;

use LaCochera\Shared\Domain\Transaction;
use PDO;
use Throwable;

final class PdoTransaction implements Transaction
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function run(callable $work): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $result = $work();
            $this->pdo->commit();

            return $result;
        } catch (Throwable $error) {
            $this->pdo->rollBack();
            throw $error;
        }
    }
}
