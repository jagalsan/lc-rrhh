<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

enum AuditAction: string
{
    case ClockIn = 'clock_in';
    case BreakStart = 'break_start';
    case BreakEnd = 'break_end';
    case ClockOut = 'clock_out';
    case ManualCreate = 'manual_create';
    case Approve = 'approve';
    case Reject = 'reject';
    case Correct = 'correct';
    case CorrectionRejected = 'correction_rejected';
}
