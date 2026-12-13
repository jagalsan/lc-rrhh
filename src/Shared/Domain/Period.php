<?php

declare(strict_types=1);

namespace LaCochera\Shared\Domain;

final class Period
{
    public const DAY = 'day';
    public const WEEK = 'week';
    public const MONTH = 'month';

    private function __construct(
        public readonly string $kind,
        public readonly LocalDate $from,
        public readonly LocalDate $to,
        public readonly LocalDate $anchor,
    ) {
    }

    public static function containing(string $kind, LocalDate $anchor): self
    {
        return match ($kind) {
            self::DAY => new self(self::DAY, $anchor, $anchor, $anchor),
            self::MONTH => new self(self::MONTH, $anchor->startOfMonth(), $anchor->endOfMonth(), $anchor),
            default => new self(self::WEEK, $anchor->startOfWeek(), $anchor->endOfWeek(), $anchor),
        };
    }

    public function previous(): self
    {
        return self::containing($this->kind, $this->step(-1));
    }

    public function next(): self
    {
        return self::containing($this->kind, $this->step(1));
    }

    public function label(): string
    {
        return match ($this->kind) {
            self::DAY => $this->from->display(),
            self::MONTH => self::MONTH_NAMES[$this->from->month()] . ' ' . $this->from->year(),
            default => $this->from->display() . ' – ' . $this->to->display(),
        };
    }

    private const MONTH_NAMES = [
        1 => 'enero', 2 => 'febrero', 3 => 'marzo', 4 => 'abril', 5 => 'mayo', 6 => 'junio',
        7 => 'julio', 8 => 'agosto', 9 => 'septiembre', 10 => 'octubre', 11 => 'noviembre', 12 => 'diciembre',
    ];

    private function step(int $direction): LocalDate
    {
        return match ($this->kind) {
            self::DAY => $this->anchor->addDays($direction),
            self::MONTH => $this->from->addMonths($direction),
            default => $this->anchor->addDays(7 * $direction),
        };
    }
}
