<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain;

use DateTimeImmutable;

interface PrivacyNoticeStore
{
    public function markAccepted(int $userId, DateTimeImmutable $at): void;
}
