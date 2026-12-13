<?php

declare(strict_types=1);

namespace LaCochera\Absences\Infrastructure;

use LaCochera\Absences\Domain\AbsenceType;
use LaCochera\Absences\Domain\AbsenceTypeRepository;
use LaCochera\Absences\Domain\Exception\AbsenceTypeNotFoundException;
use PDO;

final class PdoAbsenceTypeRepository implements AbsenceTypeRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function get(int $id): AbsenceType
    {
        $statement = $this->pdo->prepare('SELECT ' . AbsenceRowMapper::TYPE_COLUMNS . ' FROM absence_types t WHERE t.id = ?');
        $statement->execute([$id]);
        $row = $statement->fetch();

        return is_array($row) ? AbsenceRowMapper::type($row) : throw new AbsenceTypeNotFoundException();
    }

    public function all(): array
    {
        $statement = $this->pdo->query('SELECT ' . AbsenceRowMapper::TYPE_COLUMNS . ' FROM absence_types t ORDER BY t.active DESC, t.sort_order, t.name');

        return $statement === false ? [] : array_values(array_map(AbsenceRowMapper::type(...), $statement->fetchAll()));
    }

    public function save(AbsenceType $type): void
    {
        $values = [
            $type->name, $type->color, $type->dayKind->value, (int) $type->paid, (int) $type->requiresProof,
            (int) $type->requiresApproval, $type->annualLimitDays, $type->maxDaysPerRequest, $type->legalBasis,
            (int) $type->hiddenFromPeers, (int) $type->requiresKinship, (int) $type->openEnded,
            (int) $type->countsAsVacation, (int) $type->active, $type->sortOrder,
        ];
        if ($type->id === 0) {
            $this->pdo->prepare(
                'INSERT INTO absence_types (name, color, day_kind, paid, requires_proof, requires_approval, annual_limit_days,
                    max_days_per_request, legal_basis, hidden_from_peers, requires_kinship, open_ended, counts_as_vacation, active, sort_order)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute($values);

            return;
        }
        $this->pdo->prepare(
            'UPDATE absence_types SET name = ?, color = ?, day_kind = ?, paid = ?, requires_proof = ?, requires_approval = ?,
                annual_limit_days = ?, max_days_per_request = ?, legal_basis = ?, hidden_from_peers = ?, requires_kinship = ?,
                open_ended = ?, counts_as_vacation = ?, active = ?, sort_order = ? WHERE id = ?'
        )->execute([...$values, $type->id]);
    }
}
