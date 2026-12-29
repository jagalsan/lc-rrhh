<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var \LaCochera\Shared\Domain\Period $period
 * @var list<\LaCochera\Projects\Domain\ProjectReportRow> $rows
 * @var list<\LaCochera\Projects\Domain\ProjectTotals> $totals
 */
$totalB = 0;
$totalNB = 0;
$totalCost = 0;
$totalRevenue = 0;
foreach ($totals as $total) {
    $totalB += $total->billableMinutes;
    $totalNB += $total->nonBillableMinutes;
    $totalCost += $total->costCents ?? 0;
    $totalRevenue += $total->revenueCents ?? 0;
}
?>
<section class="card">
    <h1>Rentabilidad por proyecto</h1>
    <p class="muted">Solo socios: compara lo que cuestan las horas (coste/hora de cada persona) con lo que paga el cliente (tarifa €/h o fee mensual prorrateada).</p>
    <?= $this->partial('time/_period_nav', ['period' => $period, 'path' => '/admin/report/projects', 'extra' => []]) ?>
    <div class="table-wrap">
    <table>
        <thead><tr><th scope="col">Proyecto</th><th scope="col">H. facturables</th><th scope="col">H. no facturables</th><th scope="col">Coste</th><th scope="col">Facturado</th><th scope="col">Margen</th></tr></thead>
        <tbody>
        <?php foreach ($totals as $total) : ?>
            <tr>
                <th scope="row"><?= $this->e($total->projectName) ?></th>
                <td><?= $this->e($this->minutes($total->billableMinutes)) ?></td>
                <td><?= $this->e($this->minutes($total->nonBillableMinutes)) ?></td>
                <td><?= $total->costCents === null ? '—' : $this->e($this->euros($total->costCents)) ?></td>
                <td><?= $total->revenueCents === null ? '—' : $this->e($this->euros($total->revenueCents)) . ($total->feeBased ? ' (fee)' : '') ?></td>
                <?php $margin = $total->marginCents(); ?>
                <td><?= $margin === null ? '—' : '<span class="badge badge--' . ($margin >= 0 ? 'ok' : 'bad') . '">' . $this->e($this->euros($margin)) . '</span>' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <?php if ($totals !== []) : ?>
        <tfoot><tr><th scope="row">Total</th><td><?= $this->e($this->minutes($totalB)) ?></td><td><?= $this->e($this->minutes($totalNB)) ?></td><td><?= $this->e($this->euros($totalCost)) ?></td><td><?= $this->e($this->euros($totalRevenue)) ?></td><td><?= $this->e($this->euros($totalRevenue - $totalCost)) ?></td></tr></tfoot>
        <?php endif; ?>
    </table>
    </div>
    <h2>Detalle por servicio</h2>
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
    </table>
    </div>
    <p class="muted">«—» significa que falta la tarifa o fee del proyecto o el coste/hora de alguna persona. Configúralo en Proyectos y en Personas.</p>
</section>
