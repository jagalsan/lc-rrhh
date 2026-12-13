<?php

declare(strict_types=1);

namespace LaCochera\Absences\Domain;

enum AbsenceStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
}
