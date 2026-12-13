<?php

declare(strict_types=1);

namespace LaCochera\Shared\Domain;

final class EmailMessage
{
    public function __construct(
        public readonly string $to,
        public readonly string $subject,
        public readonly string $body,
        public readonly string $template,
        public readonly ?int $userId = null,
    ) {
    }
}
