<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain;

enum AuthTokenType: string
{
    case Invite = 'invite';
    case Reset = 'reset';
}
