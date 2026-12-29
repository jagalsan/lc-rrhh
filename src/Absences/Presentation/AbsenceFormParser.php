<?php

declare(strict_types=1);

namespace LaCochera\Absences\Presentation;

use LaCochera\Absences\Application\AbsenceRequest;
use LaCochera\Absences\Domain\Kinship;
use LaCochera\Shared\Domain\LocalDate;
use LaCochera\Shared\Presentation\Http\Request;

final class AbsenceFormParser
{
    public static function parse(Request $request): AbsenceRequest
    {
        $end = $request->input('end');

        return new AbsenceRequest(
            $request->inputInt('type_id') ?? 0,
            LocalDate::fromString($request->input('start')),
            $end === '' ? null : LocalDate::fromString($end),
            $request->input('starts_at_midday') === '1',
            $request->input('ends_at_midday') === '1',
            $request->input('reason'),
            Kinship::tryFrom($request->input('kinship')),
            $request->input('with_travel') === '1',
        );
    }
}
