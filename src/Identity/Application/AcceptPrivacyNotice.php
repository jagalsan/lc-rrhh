<?php

declare(strict_types=1);

namespace LaCochera\Identity\Application;

use LaCochera\Identity\Domain\PrivacyNoticeStore;
use LaCochera\Shared\Domain\Clock;

final class AcceptPrivacyNotice
{
    public function __construct(private readonly PrivacyNoticeStore $store, private readonly Clock $clock)
    {
    }

    public function execute(int $userId): void
    {
        $this->store->markAccepted($userId, $this->clock->now());
    }
}
