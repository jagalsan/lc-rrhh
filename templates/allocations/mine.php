<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var \LaCochera\Shared\Domain\Period $period
 * @var list<\LaCochera\Projects\Domain\AllocationItem> $items
 * @var int $billableMinutes
 * @var int $nonBillableMinutes
 * @var list<\LaCochera\Projects\Domain\Project> $projects
 * @var list<\LaCochera\Projects\Domain\Service> $services
 * @var \LaCochera\Projects\Domain\Allocation|null $editing
 * @var \LaCochera\Shared\Domain\LocalDate $today
 */
$isEdit = $editing !== null;
$oldHours = $this->old('hours', $isEdit ? $this->days($editing->minutes / 60) : '');
?>
<section class="card">
    <h1>Mis horas</h1>
    <?= $this->partial('time/_period_nav', ['period' => $period, 'path' => '/allocations', 'extra' => []]) ?>
    <p>Facturable: <strong><?= $this->e($this->minutes($billableMinutes)) ?></strong> · No facturable: <strong><?= $this->e($this->minutes($nonBillableMinutes)) ?></strong></p>
    <div class="table-wrap">
    <table>
        <thead><tr><th scope="col">Fecha</th><th scope="col">Proyecto</th><th scope="col">Servicio</th><th scope="col">Horas</th><th scope="col">Facturable</th><th scope="col">Nota</th><th scope="col"><span class="visually-hidden">Acciones</span></th></tr></thead>
        <tbody>
        <?php foreach ($items as $item) : ?>
            <tr>
                <th scope="row"><?= $this->e($this->date($item->allocation->date)) ?></th>
                <td><span class="project-dot" style="background: <?= $this->e($item->projectColor) ?>"></span><?= $this->e($item->projectName) ?></td>
                <td><?= $this->e($item->serviceName) ?></td>
                <td><?= $this->e($this->minutes($item->allocation->minutes)) ?></td>
                <td><?= $item->allocation->billable ? '<span class="badge badge--ok">Sí</span>' : '<span class="badge badge--neutral">No</span>' ?></td>
                <td><?= $this->e($item->allocation->note) ?></td>
                <td class="table-actions">
                    <a class="button button--link" href="<?= $this->e($this->url('/allocations', ['id' => $item->allocation->id, 'period' => $period->kind, 'date' => $period->anchor->toString()])) ?>">Editar</a>
                    <form method="post" action="/allocations/delete"><?= $this->csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int) $item->allocation->id ?>">
                        <button class="button button--link" type="submit">Quitar</button></form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if ($items === []) : ?><tr><td colspan="7">Sin horas imputadas en este periodo. Anota en qué proyecto trabajaste cada día.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</section>
<section class="card card--narrow">
    <h2><?= $isEdit ? 'Editar imputación' : 'Imputar horas' ?></h2>
    <?php if ($projects === []) : ?>
        <p>Todavía no hay proyectos activos. Pide a un admin que los cree.</p>
    <?php else : ?>
    <form method="post" action="/allocations">
        <?= $this->csrfField() ?>
        <input type="hidden" name="id" value="<?= (int) ($editing?->id ?? 0) ?>">
        <div class="field-row">
            <div class="field"><label for="project_id">Proyecto</label>
                <select id="project_id" name="project_id" required>
                    <?php foreach ($projects as $project) : ?>
                        <option value="<?= (int) $project->id ?>"<?= $this->flag($this->old('project_id', (string) ($editing?->projectId ?? '')) === (string) $project->id, ' selected') ?>><?= $this->e($project->name) ?><?= $project->internal ? ' (interno)' : '' ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="field"><label for="service_id">Servicio</label>
                <select id="service_id" name="service_id" required>
                    <?php foreach ($services as $service) : ?>
                        <option value="<?= (int) $service->id ?>"<?= $this->flag($this->old('service_id', (string) ($editing?->serviceId ?? '')) === (string) $service->id, ' selected') ?>><?= $this->e($service->name) ?></option>
                    <?php endforeach; ?>
                </select></div>
        </div>
        <div class="field-row">
            <div class="field"><label for="date">Fecha</label><input id="date" name="date" type="date" max="<?= $this->e($today->toString()) ?>" value="<?= $this->e($this->old('date', $isEdit ? $editing->date->toString() : $today->toString())) ?>" required></div>
            <div class="field"><label for="hours">Horas (ej. 1,5)</label><input id="hours" name="hours" type="text" inputmode="decimal" value="<?= $this->e($oldHours) ?>" required></div>
        </div>
        <label><input type="checkbox" name="billable" value="1"<?= $this->flag($this->old('billable', ($editing?->billable ?? true) ? '1' : '0') === '1', ' checked') ?>> Facturable al cliente</label>
        <div class="field"><label for="note">Nota (opcional)</label><input id="note" name="note" type="text" maxlength="500" value="<?= $this->e($this->old('note', $editing->note ?? '')) ?>"></div>
        <p><button class="button" type="submit"><?= $isEdit ? 'Guardar cambios' : 'Imputar' ?></button>
        <?php if ($isEdit) : ?><a class="button button--link" href="/allocations">Cancelar</a><?php endif; ?></p>
    </form>
    <?php endif; ?>
</section>
