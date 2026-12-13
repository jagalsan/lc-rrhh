<?php

declare(strict_types=1);

namespace LaCochera\Shared\Presentation;

use LaCochera\Shared\Infrastructure\Migration\MigrationRunner;
use LaCochera\Shared\Presentation\Http\Request;
use LaCochera\Shared\Presentation\Http\Response;
use Throwable;

final class MigrateController
{
    /** @param callable(?string): void $seedInitialUsers */
    public function __construct(
        private readonly MigrationRunner $runner,
        private readonly mixed $seedInitialUsers,
        private readonly string $expectedToken,
    ) {
    }

    public function run(Request $request): Response
    {
        if ($this->expectedToken === '' || !hash_equals($this->expectedToken, $request->migrateToken())) {
            return Response::text('Not found', 404);
        }
        try {
            $applied = $this->runner->run();
            ($this->seedInitialUsers)($request->input('admin_initial_password'));
        } catch (Throwable $error) {
            error_log('Migration failed: ' . $error->getMessage());

            return Response::text('Migration failed: ' . $error->getMessage(), 500);
        }

        return Response::text('Applied: ' . ($applied === [] ? 'nothing to do' : implode(', ', $applied)), 200);
    }
}
