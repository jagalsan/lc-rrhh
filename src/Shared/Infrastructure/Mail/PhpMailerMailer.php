<?php

declare(strict_types=1);

namespace LaCochera\Shared\Infrastructure\Mail;

use LaCochera\Shared\Domain\EmailMessage;
use LaCochera\Shared\Domain\Mailer;
use LaCochera\Shared\Infrastructure\Config;
use PHPMailer\PHPMailer\PHPMailer;

final class PhpMailerMailer implements Mailer
{
    public function __construct(private readonly Config $config)
    {
    }

    public function send(EmailMessage $message): void
    {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host = $this->config->require('MAIL_HOST');
        $mail->Port = (int) $this->config->get('MAIL_PORT', '587');
        $mail->SMTPAuth = $this->config->get('MAIL_USERNAME') !== '';
        $mail->Username = $this->config->get('MAIL_USERNAME');
        $mail->Password = $this->config->get('MAIL_PASSWORD');
        $mail->SMTPSecure = $this->config->get('MAIL_ENCRYPTION', 'tls');
        $mail->CharSet = PHPMailer::CHARSET_UTF8;
        $mail->setFrom($this->config->get('MAIL_FROM_ADDRESS', 'rrhh@lacocherastudio.com'), $this->config->get('MAIL_FROM_NAME', 'La Cochera Horarios'));
        $mail->addAddress($message->to);
        $mail->Subject = $message->subject;
        $mail->Body = $message->body;
        $mail->send();
    }
}
