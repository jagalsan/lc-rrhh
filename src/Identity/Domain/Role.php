<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain;

enum Role: string
{
    case Employee = 'employee';
    case Admin = 'admin';
}
