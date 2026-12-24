<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var \LaCochera\Shared\Domain\Period $period
 * @var list<\LaCochera\Projects\Domain\ProjectReportRow> $rows
 */
$totalB = 0;
$totalNB = 0;
$totalCost = 0;
$totalRevenue = 0;
foreach ($rows as $row) {
    $totalB += $row->billableMinutes;
    $totalNB += $row->nonBillableMinutes;
    $totalCost += $row->costCents ?? 0;
    $totalRevenue += $row->revenueCents ?? 0;
}
?>
<section class="card">
    <h1>Rentabilidad por proyecto</h1>
    <p class="muted">Solo socios: compara lo que cuestan las horas (coste/hora de cada persona) con lo que paga el cliente (tarifa €/h del proyecto).</p>
    <?= $this->partial('time/_period_nav', ['period' => $period, 'path' => '/admin/report/projects', 'extra' => []]) ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th scope="col">Proyecto</th><th scope="col">Servicio</th><th scope="col">H. facturables</th><th scope="col">H. no facturables</th><th scope="col">Coste</th><th scope="col">Facturado</th><th scope="col">Margen</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row) : ?>
            <tr>
                <th scope="row"><?= $this->e($row->projectName) ?></th>
                <td><?= $this->e($row->serviceName) ?></td>
                <td><?= $this->e($this->minutes($row->billableMinutes)) ?></td>
                <td><?= $this->e($this->minutes($row->nonBillableMinutes)) ?></td>
                <td><?= $row->costCents === null ? '—' : $this->e($this->euros($row->costCents)) ?></td>
                <td><?= $row->revenueCents === null ? '—' : $this->e($this->euros($row->revenueCents)) ?></td>
                <?php $margin = $row->marginCents(); ?>
                <td><?= $margin === null ? '—' : '<span class="badge badge--' . ($margin >= 0 ? 'ok' : 'bad') . '">' . $this->e($this->euros($margin)) . '</span>' ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if ($rows === []) : ?><tr><td colspan="7">Sin horas imputadas en este periodo.</td></tr><?php endif; ?>
        </tbody>
        <?php if ($rows !== []) : ?>
        <tfoot><tr><th scope="row">Total</th><td></td><td><?= $this->e($this->minutes($totalB)) ?></td><td><?= $this->e($this->minutes($totalNB)) ?></td><td><?= $this->e($this->euros($totalCost)) ?></td><td><?= $this->e($this->euros($totalRevenue)) ?></td><td><?= $this->e($this->euros($totalRevenue - $totalCost)) ?></td></tr></tfoot>
        <?php endif; ?>
    </table>
    </div>
    <p class="muted">«—» significa que falta la tarifa del proyecto o el coste/hora de alguna persona. Configúralo en Proyectos y en Personas.</p>
</section>
