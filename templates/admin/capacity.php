<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var \LaCochera\Shared\Domain\Period $period
 * @var list<\LaCochera\Projects\Domain\CapacityRow> $rows
 */
?>
<section class="card">
    <h1>Capacidad</h1>
    <p class="muted">Quién está de vacaciones o ya tiene la semana cargada de horas imputadas, para repartir entregas.</p>
    <?= $this->partial('time/_period_nav', ['period' => $period, 'path' => '/admin/capacity', 'extra' => []]) ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th scope="col">Persona</th><th scope="col">Estado</th><th scope="col">Días ausente</th><th scope="col">Horas previstas</th><th scope="col">Horas imputadas</th><th scope="col">Libres</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row) : ?>
            <tr>
                <th scope="row"><?= $this->e($row->userName) ?></th>
                <td><?= $row->isFullyAbsent() ? '<span class="badge badge--neutral">Ausente</span>' : ($row->isOverloaded() ? '<span class="badge badge--warn">Cargada</span>' : '<span class="badge badge--ok">Disponible</span>') ?></td>
                <td><?= $this->e($this->days($row->absenceDays)) ?></td>
                <td><?= $this->e($this->minutes($row->expectedMinutes)) ?></td>
                <td><?= $this->e($this->minutes($row->allocatedMinutes)) ?></td>
                <td><?= $this->e($this->minutes($row->freeMinutes())) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
