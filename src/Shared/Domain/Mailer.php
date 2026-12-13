<?php

declare(strict_types=1);

namespace LaCochera\Shared\Domain;

interface Mailer
{
    public function send(EmailMessage $message): void;
}
