<?php

declare(strict_types=1);

namespace LaCochera\Shared\Infrastructure\Mail;

use LaCochera\Shared\Domain\EmailMessage;
use LaCochera\Shared\Domain\Mailer;

/** Local development only: writes emails to a file instead of sending them. */
final class FileMailer implements Mailer
{
    public function __construct(private readonly string $path)
    {
    }

    public function send(EmailMessage $message): void
    {
        file_put_contents($this->path, "To: {$message->to}\nSubject: {$message->subject}\n\n{$message->body}\n\n----\n", FILE_APPEND);
    }
}
