<?php

declare(strict_types=1);

namespace LaCochera\Tests\Support;

use LaCochera\Shared\Domain\EmailMessage;
use LaCochera\Shared\Domain\Mailer;

final class InMemoryMailer implements Mailer
{
    /** @var list<EmailMessage> */
    public array $sent = [];

    public function send(EmailMessage $message): void
    {
        $this->sent[] = $message;
    }
}
