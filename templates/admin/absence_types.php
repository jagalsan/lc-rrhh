<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var list<\LaCochera\Absences\Domain\AbsenceType> $types
 * @var int|null $editing
 */
$edit = null;
foreach ($types as $type) {
    if ($type->id === $editing) {
        $edit = $type;
    }
}
$num = fn (?float $v): string => $v === null ? '' : $this->days($v);
?>
<section class="card">
    <h1>Tipos de ausencia</h1>
    <p class="muted">Los valores se pueden editar porque la normativa cambia. Revisa la base legal con tu asesoría laboral.</p>
    <div class="table-wrap">
    <table>
        <thead><tr><th scope="col">Tipo</th><th scope="col">Días</th><th scope="col">Límite anual</th><th scope="col">Aprobación</th><th scope="col">Visible a otros</th><th scope="col">Activo</th></tr></thead>
        <tbody>
        <?php foreach ($types as $type) : ?>
            <tr>
                <th scope="row"><span class="dot" style="background:<?= $this->e($type->color) ?>"></span> <a href="/admin/absence-types?id=<?= (int) $type->id ?>#form"><?= $this->e($type->name) ?></a></th>
                <td><?= $this->e($this->label($type->dayKind)) ?></td>
                <td><?= $type->annualLimitDays === null ? '—' : $this->e($this->days($type->annualLimitDays)) ?></td>
                <td><?= $type->requiresApproval ? 'Sí' : 'No' ?></td>
                <td><?= $type->hiddenFromPeers ? 'Como «Ausente»' : 'Tipo visible' ?></td>
                <td><?= $type->active ? 'Sí' : 'No' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
<section class="card card--narrow" id="form">
    <h2><?= $edit === null ? 'Nuevo tipo' : 'Editar «' . $this->e($edit->name) . '»' ?></h2>
    <form method="post" action="/admin/absence-types">
        <?= $this->csrfField() ?>
        <input type="hidden" name="id" value="<?= (int) ($edit?->id ?? 0) ?>">
        <div class="field"><label for="name">Nombre</label><input id="name" name="name" type="text" value="<?= $this->e($this->old('name', $edit?->name ?? '')) ?>" required></div>
        <div class="field-row">
            <div class="field"><label for="color">Color</label><input id="color" name="color" type="color" value="<?= $this->e($this->old('color', $edit?->color ?? '#982000')) ?>"></div>
            <div class="field"><label for="day_kind">Días</label>
                <select id="day_kind" name="day_kind">
                    <?php foreach (\LaCochera\Absences\Domain\DayKind::cases() as $kind) : ?>
                        <option value="<?= $this->e($kind->value) ?>"<?= $this->flag($this->old('day_kind', ($edit?->dayKind ?? \LaCochera\Absences\Domain\DayKind::Working)->value) === $kind->value, ' selected') ?>><?= $this->e($this->label($kind)) ?></option>
                    <?php endforeach; ?>
                </select></div>
        </div>
        <div class="field-row">
            <div class="field"><label for="annual_limit_days">Límite anual (días; vacío = sin límite)</label><input id="annual_limit_days" name="annual_limit_days" type="text" inputmode="decimal" value="<?= $this->e($this->old('annual_limit_days', $num($edit?->annualLimitDays))) ?>"></div>
            <div class="field"><label for="max_days_per_request">Máximo por solicitud</label><input id="max_days_per_request" name="max_days_per_request" type="text" inputmode="decimal" value="<?= $this->e($this->old('max_days_per_request', $num($edit?->maxDaysPerRequest))) ?>"></div>
        </div>
        <div class="field"><label for="legal_basis">Base legal</label><textarea id="legal_basis" name="legal_basis" rows="2"><?= $this->e($this->old('legal_basis', $edit?->legalBasis ?? '')) ?></textarea></div>
        <?php
        $flags = ['paid' => ['Retribuida', $edit?->paid ?? true], 'requires_proof' => ['Requiere justificante', $edit?->requiresProof ?? false], 'requires_approval' => ['Requiere aprobación', $edit?->requiresApproval ?? true], 'hidden_from_peers' => ['Se muestra como «Ausente» a los demás', $edit?->hiddenFromPeers ?? false], 'requires_kinship' => ['Pide parentesco (duelo)', $edit?->requiresKinship ?? false], 'open_ended' => ['Admite fecha de fin abierta', $edit?->openEnded ?? false], 'counts_as_vacation' => ['Cuenta como vacaciones', $edit?->countsAsVacation ?? false], 'active' => ['Activo', $edit?->active ?? true]];
        foreach ($flags as $name => [$label, $default]) : ?>
            <label><input type="checkbox" name="<?= $name ?>" value="1"<?= $this->flag($this->old($name, $default ? '1' : '0') === '1', ' checked') ?>> <?= $this->e($label) ?></label>
        <?php endforeach; ?>
        <div class="field"><label for="sort_order">Orden</label><input id="sort_order" name="sort_order" type="number" value="<?= $this->e($this->old('sort_order', (string) ($edit?->sortOrder ?? 0))) ?>"></div>
        <button class="button" type="submit">Guardar tipo</button>
    </form>
</section>
