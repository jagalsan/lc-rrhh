<?php

declare(strict_types=1);

namespace LaCochera\Absences\Application;

use LaCochera\Absences\Domain\Absence;
use LaCochera\Absences\Domain\AbsenceQueries;
use LaCochera\Absences\Domain\AbsenceRepository;
use LaCochera\Absences\Domain\AbsenceStatus;
use LaCochera\Absences\Domain\AbsenceType;
use LaCochera\Absences\Domain\AbsenceTypeRepository;
use LaCochera\Absences\Domain\BereavementRules;
use LaCochera\Absences\Domain\DateRange;
use LaCochera\Absences\Domain\DayCounter;
use LaCochera\Absences\Domain\DayKind;
use LaCochera\Absences\Domain\Exception\AnnualLimitExceededException;
use LaCochera\Absences\Domain\Exception\InvalidAbsenceException;
use LaCochera\Absences\Domain\Exception\KinshipRequiredException;
use LaCochera\Absences\Domain\Exception\NoDaysToRequestException;
use LaCochera\Absences\Domain\Exception\OverlappingAbsenceException;
use LaCochera\Absences\Domain\HolidayCalendar;
use LaCochera\Absences\Domain\VacationEntitlement;
use LaCochera\Absences\Domain\VacationNoticePolicy;
use LaCochera\Identity\Domain\User;
use LaCochera\Shared\Domain\Clock;
use LaCochera\Shared\Domain\LocalDate;

/** Validates a request against every business rule and prices it in days, without saving anything. */
final class AbsencePlanner
{
    public function __construct(
        private readonly AbsenceTypeRepository $types,
        private readonly AbsenceRepository $absences,
        private readonly AbsenceQueries $queries,
        private readonly HolidayCalendar $holidays,
        private readonly Clock $clock,
    ) {
    }

    public function plan(User $person, AbsenceRequest $request, int $createdBy, ?int $approvedBy): PlannedAbsence
    {
        $type = $this->types->get($request->typeId);
        if (!$type->active) {
            throw new InvalidAbsenceException('Ese tipo de ausencia ya no está disponible.');
        }
        $range = $this->rangeFor($type, $request);
        $days = $range->end === null ? 0.0 : $this->countDays($type, $range, $request);
        if ($range->end !== null && $days <= 0) {
            throw new NoDaysToRequestException();
        }
        $this->assertKinship($type, $request, $days);
        $this->assertWithinRequestLimit($type, $days);
        if ($this->absences->activeOverlapping($person->id, $range)) {
            throw new OverlappingAbsenceException();
        }
        $this->assertWithinAnnualLimit($person, $type, $range->start->year(), $days);

        $now = $this->clock->now();
        $autoApproved = $approvedBy !== null || !$type->requiresApproval;
        $absence = new Absence(
            0,
            $person->id,
            $type->id,
            $range,
            $request->startsAtMidday,
            $request->endsAtMidday,
            $days,
            $autoApproved ? AbsenceStatus::Approved : AbsenceStatus::Pending,
            trim($request->reason),
            $request->kinship,
            $now,
            $createdBy,
            $autoApproved ? $approvedBy : null,
            $autoApproved ? $now : null,
            $autoApproved && $approvedBy === null ? 'Este tipo de ausencia no requiere aprobación.' : '',
        );

        return new PlannedAbsence($absence, $this->warnings($person, $type, $range));
    }

    private function rangeFor(AbsenceType $type, AbsenceRequest $request): DateRange
    {
        if ($request->end === null && !$type->openEnded) {
            throw new InvalidAbsenceException('Indica la fecha de fin.');
        }

        return new DateRange($request->start, $request->end);
    }

    private function countDays(AbsenceType $type, DateRange $range, AbsenceRequest $request): float
    {
        $holidays = $type->dayKind === DayKind::Working && $range->end !== null
            ? $this->holidays->datesBetween($range->start, $range->end)
            : [];

        return DayCounter::count($range, $type->dayKind, $request->startsAtMidday, $request->endsAtMidday, $holidays);
    }

    private function assertKinship(AbsenceType $type, AbsenceRequest $request, float $days): void
    {
        if (!$type->requiresKinship) {
            return;
        }
        if ($request->kinship === null) {
            throw new KinshipRequiredException();
        }
        $allowed = BereavementRules::maxWorkingDays($request->kinship, $request->withTravel);
        if ($days > $allowed) {
            throw new InvalidAbsenceException("Con ese parentesco el permiso es de {$allowed} días laborables como máximo.");
        }
    }

    private function assertWithinRequestLimit(AbsenceType $type, float $days): void
    {
        if ($type->maxDaysPerRequest !== null && $days > $type->maxDaysPerRequest) {
            throw new InvalidAbsenceException(sprintf('«%s» permite %s días como máximo por solicitud.', $type->name, $this->number($type->maxDaysPerRequest)));
        }
    }

    private function assertWithinAnnualLimit(User $person, AbsenceType $type, int $year, float $days): void
    {
        $limit = $type->countsAsVacation
            ? VacationEntitlement::forYear($person->vacationDaysPerYear, $person->startDate, $person->endDate, $year)
            : $type->annualLimitDays;
        if ($limit === null) {
            return;
        }
        $taken = $this->absences->daysInYear($person->id, $type->id, $year, AbsenceStatus::Approved)
            + $this->absences->daysInYear($person->id, $type->id, $year, AbsenceStatus::Pending);
        if ($taken + $days > $limit) {
            throw new AnnualLimitExceededException(sprintf(
                'Te quedan %s días de «%s» en %d y pides %s.',
                $this->number(max(0.0, $limit - $taken)),
                $type->name,
                $year,
                $this->number($days),
            ));
        }
    }

    /** @return list<string> */
    private function warnings(User $person, AbsenceType $type, DateRange $range): array
    {
        $warnings = [];
        if ($type->countsAsVacation && VacationNoticePolicy::isShortNotice($range->start, LocalDate::of($this->clock->now()))) {
            $warnings[] = 'Las vacaciones se piden con menos de ' . VacationNoticePolicy::MINIMUM_NOTICE_MONTHS . ' meses de antelación.';
        }
        $names = array_unique(array_map(
            static fn ($item): string => $item->userName,
            $this->queries->overlappingOthers($person->id, $range),
        ));
        if ($names !== []) {
            $warnings[] = 'Coincide con ausencias de: ' . implode(', ', $names) . '.';
        }

        return $warnings;
    }

    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 1, ',', ''), '0'), ',');
    }
}
