<?php

declare(strict_types=1);

namespace LaCochera\TimeTracking\Domain;

final class Duration
{
    public static function format(int $minutes): string
    {
        $sign = $minutes < 0 ? '-' : '';
        $abs = abs($minutes);

        return sprintf('%s%d:%02d h', $sign, intdiv($abs, 60), $abs % 60);
    }
}
