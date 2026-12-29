<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var \LaCochera\Shared\Domain\LocalDate $from
 * @var \LaCochera\Shared\Domain\LocalDate $to
 * @var list<\LaCochera\TimeTracking\Domain\Incident> $incidents
 * @var array<int, string> $people
 */
?>
<section class="card">
    <h1>Incidencias</h1>
    <p class="muted">Solo para personas con el control horario activado.</p>
    <form method="get" action="/admin/incidents" class="filters">
        <div class="field"><label for="from">Desde</label><input id="from" name="from" type="date" value="<?= $this->e($from->toString()) ?>"></div>
        <div class="field"><label for="to">Hasta</label><input id="to" name="to" type="date" value="<?= $this->e($to->toString()) ?>"></div>
        <button class="button" type="submit">Buscar</button>
    </form>
    <div class="table-wrap">
    <table>
        <thead><tr><th scope="col">Día</th><th scope="col">Persona</th><th scope="col">Incidencia</th><th scope="col">Detalle</th></tr></thead>
        <tbody>
        <?php foreach ($incidents as $incident) : ?>
            <tr>
                <th scope="row"><?= $this->e($this->date($incident->date)) ?></th>
                <td><a href="/admin/time?user=<?= (int) $incident->userId ?>&amp;period=day&amp;date=<?= $this->e($incident->date->toString()) ?>"><?= $this->e($people[$incident->userId] ?? 'Persona') ?></a></td>
                <td><?= $this->e($this->label($incident->type)) ?></td>
                <td><?= $this->e($incident->detail) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if ($incidents === []) : ?><tr><td colspan="4">Sin incidencias en este periodo. Ejemplar.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</section>
