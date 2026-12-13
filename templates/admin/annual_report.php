<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var int $year
 * @var list<\LaCochera\Absences\Application\AnnualReportRow> $rows
 */
?>
<section class="card">
    <h1>Informe anual <?= (int) $year ?></h1>
    <p><a href="/admin/report/annual?year=<?= $year - 1 ?>">&larr; <?= $year - 1 ?></a> · <a href="/admin/report/annual?year=<?= $year + 1 ?>"><?= $year + 1 ?> &rarr;</a></p>
    <div class="table-wrap">
    <table>
        <thead><tr><th scope="col">Persona</th><th scope="col">Derecho</th><th scope="col">Vacaciones aprobadas</th><th scope="col">Pendientes</th><th scope="col">Disponibles</th><th scope="col">Otras ausencias aprobadas (días)</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row) : ?>
            <tr>
                <th scope="row"><?= $this->e($row->personName) ?></th>
                <td><?= $this->e($this->days($row->vacationEntitlement)) ?></td>
                <td><?= $this->e($this->days($row->vacationApproved)) ?></td>
                <td><?= $this->e($this->days($row->vacationPending)) ?></td>
                <td><?= $this->e($this->days($row->vacationAvailable())) ?></td>
                <td><?php foreach ($row->daysByType as $type => $days) : if ($type === 'Vacaciones') { continue; } ?><?= $this->e($type) ?>: <?= $this->e($this->days($days)) ?><br><?php endforeach; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
