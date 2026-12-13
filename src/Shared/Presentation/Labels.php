<?php

declare(strict_types=1);

namespace LaCochera\Shared\Presentation;

use LaCochera\Absences\Domain\AbsenceStatus;
use LaCochera\Absences\Domain\DayKind;
use LaCochera\Absences\Domain\HolidayScope;
use LaCochera\Absences\Domain\Kinship;
use LaCochera\Identity\Domain\Relationship;
use LaCochera\Identity\Domain\Role;
use LaCochera\TimeTracking\Domain\AuditAction;
use LaCochera\TimeTracking\Domain\EntryMode;
use LaCochera\TimeTracking\Domain\EntrySource;
use LaCochera\TimeTracking\Domain\EntryStatus;
use LaCochera\TimeTracking\Domain\IncidentType;
use UnitEnum;

final class Labels
{
    public static function of(UnitEnum $value): string
    {
        if ($value instanceof Kinship) {
            return $value->label();
        }

        return match ($value) {
            EntryMode::Office => 'Oficina',
            EntryMode::Remote => 'Teletrabajo',
            EntrySource::Clock => 'Fichaje',
            EntrySource::Manual => 'Manual',
            EntryStatus::Open => 'Abierta',
            EntryStatus::Closed => 'Cerrada',
            EntryStatus::PendingApproval => 'Pendiente de aprobar',
            EntryStatus::Approved => 'Aprobada',
            EntryStatus::Rejected => 'Rechazada',
            AuditAction::ClockIn => 'Entrada',
            AuditAction::BreakStart => 'Inicio de pausa',
            AuditAction::BreakEnd => 'Fin de pausa',
            AuditAction::ClockOut => 'Salida',
            AuditAction::ManualCreate => 'Jornada registrada a posteriori',
            AuditAction::Approve => 'Aprobación',
            AuditAction::Reject => 'Rechazo',
            AuditAction::Correct => 'Corrección',
            AuditAction::CorrectionRejected => 'Corrección rechazada',
            IncidentType::MissingEntry => 'Sin fichaje',
            IncidentType::OpenTooLong => 'Jornada abierta',
            IncidentType::LongDay => 'Jornada larga',
            IncidentType::ShortRest => 'Descanso corto',
            AbsenceStatus::Pending => 'Pendiente',
            AbsenceStatus::Approved => 'Aprobada',
            AbsenceStatus::Rejected => 'Rechazada',
            AbsenceStatus::Cancelled => 'Cancelada',
            DayKind::Natural => 'Naturales',
            DayKind::Working => 'Laborables',
            HolidayScope::National => 'Nacional',
            HolidayScope::Andalucia => 'Andalucía',
            HolidayScope::Local => 'Local',
            Role::Admin => 'Admin',
            Role::Employee => 'Empleado',
            Relationship::Employment => 'Laboral',
            Relationship::Partner => 'Socio',
            default => $value->name,
        };
    }
}
