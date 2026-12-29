<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

enum EntryStatus: string
{
    case Open = 'open';
    case Closed = 'closed';
    case PendingApproval = 'pending_approval';
    case Approved = 'approved';
    case Rejected = 'rejected';
}
