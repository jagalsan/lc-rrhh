<?php

declare(strict_types=1);

namespace LaCochera\Shared\Domain;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/** A calendar date without time or zone. */
final class LocalDate
{
    private const FORMAT = 'Y-m-d';

    private function __construct(private readonly DateTimeImmutable $midnightUtc)
    {
    }

    public static function fromString(string $value): self
    {
        $parsed = DateTimeImmutable::createFromFormat('!' . self::FORMAT, $value, new DateTimeZone('UTC'));
        if ($parsed === false || $parsed->format(self::FORMAT) !== $value) {
            throw new InvalidDateException("Fecha no válida: {$value}.");
        }

        return new self($parsed);
    }

    public static function of(DateTimeInterface $moment): self
    {
        return self::fromString($moment->format(self::FORMAT));
    }

    public function toString(): string
    {
        return $this->midnightUtc->format(self::FORMAT);
    }

    public function display(): string
    {
        return $this->midnightUtc->format('d/m/Y');
    }

    public function addDays(int $days): self
    {
        return new self($this->midnightUtc->modify(sprintf('%+d days', $days)));
    }

    public function addMonths(int $months): self
    {
        return new self($this->midnightUtc->modify(sprintf('%+d months', $months)));
    }

    public function isoWeekday(): int
    {
        return (int) $this->midnightUtc->format('N');
    }

    public function isWeekend(): bool
    {
        return $this->isoWeekday() >= 6;
    }

    public function year(): int
    {
        return (int) $this->midnightUtc->format('Y');
    }

    public function month(): int
    {
        return (int) $this->midnightUtc->format('n');
    }

    public function daysInMonth(): int
    {
        return (int) $this->midnightUtc->format('t');
    }

    public function startOfMonth(): self
    {
        return self::fromString($this->midnightUtc->format('Y-m-01'));
    }

    public function endOfMonth(): self
    {
        return self::fromString($this->midnightUtc->format('Y-m-t'));
    }

    public function startOfWeek(): self
    {
        return $this->addDays(1 - $this->isoWeekday());
    }

    public function endOfWeek(): self
    {
        return $this->addDays(7 - $this->isoWeekday());
    }

    public function compareTo(self $other): int
    {
        return $this->toString() <=> $other->toString();
    }

    public function equals(self $other): bool
    {
        return $this->compareTo($other) === 0;
    }

    public function isBefore(self $other): bool
    {
        return $this->compareTo($other) < 0;
    }

    public function isAfter(self $other): bool
    {
        return $this->compareTo($other) > 0;
    }

    public function daysUntil(self $other): int
    {
        return (int) $this->midnightUtc->diff($other->midnightUtc)->format('%r%a');
    }

    /** @return list<self> every date from this one to $last, both included */
    public function through(self $last): array
    {
        $dates = [];
        for ($date = $this; !$date->isAfter($last); $date = $date->addDays(1)) {
            $dates[] = $date;
        }

        return $dates;
    }

    public function atTime(string $hoursAndMinutes, DateTimeZone $zone): DateTimeImmutable
    {
        $moment = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $this->toString() . ' ' . $hoursAndMinutes, $zone);
        if ($moment === false) {
            throw new InvalidDateException("Hora no válida: {$hoursAndMinutes}.");
        }

        return $moment;
    }
}
