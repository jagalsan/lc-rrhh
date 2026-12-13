<?php

declare(strict_types=1);

namespace LaCochera\Identity\Domain;

enum Relationship: string
{
    case Employment = 'laboral';
    case Partner = 'socio';
}
