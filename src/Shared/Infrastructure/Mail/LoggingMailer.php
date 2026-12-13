<?php

declare(strict_types=1);

namespace LaCochera\Shared\Infrastructure\Mail;

use LaCochera\Shared\Domain\Clock;
use LaCochera\Shared\Domain\EmailMessage;
use LaCochera\Shared\Domain\Mailer;
use LaCochera\Shared\Infrastructure\DatabaseTime;
use PDO;
use Throwable;

/** Records every delivery attempt in email_log. A failed send is logged and never breaks the user's request. */
final class LoggingMailer implements Mailer
{
    private const STATUS_SENT = 'sent';
    private const STATUS_FAILED = 'failed';

    public function __construct(private readonly Mailer $inner, private readonly PDO $pdo, private readonly Clock $clock)
    {
    }

    public function send(EmailMessage $message): void
    {
        $error = null;
        try {
            $this->inner->send($message);
        } catch (Throwable $failure) {
            $error = $failure->getMessage();
            error_log('Email delivery failed for template ' . $message->template . ': ' . $error);
        }
        $this->pdo->prepare(
            'INSERT INTO email_log (user_id, to_email, template, subject, status, error, sent_at) VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $message->userId, $message->to, $message->template, $message->subject,
            $error === null ? self::STATUS_SENT : self::STATUS_FAILED, $error, DatabaseTime::toDatabase($this->clock->now()),
        ]);
    }
}
