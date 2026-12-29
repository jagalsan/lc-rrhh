<?php

declare(strict_types=1);

namespace LaCochera\Absences\Infrastructure;

use LaCochera\Absences\Domain\Holiday;
use LaCochera\Absences\Domain\HolidayCalendar;
use LaCochera\Absences\Domain\HolidayRepository;
use LaCochera\Absences\Domain\HolidayScope;
use LaCochera\Shared\Domain\LocalDate;
use PDO;

final class PdoHolidayRepository implements HolidayRepository, HolidayCalendar
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function forYear(int $year): array
    {
        $statement = $this->pdo->prepare('SELECT id, holiday_date, name, scope FROM holidays WHERE YEAR(holiday_date) = ? ORDER BY holiday_date, scope');
        $statement->execute([$year]);

        return $this->hydrate($statement->fetchAll());
    }

    public function between(LocalDate $from, LocalDate $to): array
    {
        $statement = $this->pdo->prepare('SELECT id, holiday_date, name, scope FROM holidays WHERE holiday_date BETWEEN ? AND ? ORDER BY holiday_date, scope');
        $statement->execute([$from->toString(), $to->toString()]);

        return $this->hydrate($statement->fetchAll());
    }

    public function add(LocalDate $date, string $name, HolidayScope $scope): void
    {
        $this->pdo->prepare('INSERT INTO holidays (holiday_date, name, scope) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE name = VALUES(name)')
            ->execute([$date->toString(), $name, $scope->value]);
    }

    public function remove(int $id): void
    {
        $this->pdo->prepare('DELETE FROM holidays WHERE id = ?')->execute([$id]);
    }

    public function datesBetween(LocalDate $from, LocalDate $to): array
    {
        $statement = $this->pdo->prepare('SELECT DISTINCT holiday_date FROM holidays WHERE holiday_date BETWEEN ? AND ? ORDER BY holiday_date');
        $statement->execute([$from->toString(), $to->toString()]);

        return array_values(array_map(static fn (string $date): LocalDate => LocalDate::fromString($date), $statement->fetchAll(PDO::FETCH_COLUMN)));
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     *
     * @return list<Holiday>
     */
    private function hydrate(array $rows): array
    {
        return array_values(array_map(static fn (array $row): Holiday => new Holiday(
            (int) $row['id'],
            LocalDate::fromString((string) $row['holiday_date']),
            (string) $row['name'],
            HolidayScope::from((string) $row['scope']),
        ), $rows));
    }
}
