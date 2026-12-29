<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var list<\LaCochera\Absences\Domain\AbsenceType> $types
 * @var list<\LaCochera\Absences\Domain\Kinship> $kinships
 * @var string $start
 * @var string $end
 * @var int $bereavementDeadlineWeeks
 * @var string $action
 * @var list<\LaCochera\Identity\Domain\User>|null $people
 */
?>
<section class="card card--narrow">
    <h1><?= $people === null ? 'Pedir ausencia' : 'Registrar ausencia (aprobada)' ?></h1>
    <form method="post" action="<?= $this->e($action) ?>" id="absence-form">
        <?= $this->csrfField() ?>
        <?php if ($people !== null) : ?>
            <div class="field"><label for="user_id">Persona</label>
                <select id="user_id" name="user_id" required>
                    <?php foreach ($people as $person) : ?>
                        <option value="<?= (int) $person->id ?>"<?= $this->flag($this->old('user_id') === (string) $person->id, ' selected') ?>><?= $this->e($person->name) ?></option>
                    <?php endforeach; ?>
                </select></div>
        <?php endif; ?>
        <div class="field"><label for="type_id">Tipo</label>
            <select id="type_id" name="type_id" required>
                <?php foreach ($types as $type) : ?>
                    <option value="<?= (int) $type->id ?>" data-kinship="<?= $type->requiresKinship ? '1' : '0' ?>" data-open-ended="<?= $type->openEnded ? '1' : '0' ?>"<?= $this->flag($this->old('type_id') === (string) $type->id, ' selected') ?>>
                        <?= $this->e($type->name) ?> (<?= $this->e(mb_strtolower($this->label($type->dayKind))) ?>)</option>
                <?php endforeach; ?>
            </select></div>
        <div class="field-row">
            <div class="field"><label for="start">Desde</label>
                <input id="start" name="start" type="date" value="<?= $this->e($this->old('start', $start)) ?>" required></div>
            <div class="field"><label for="end">Hasta</label>
                <input id="end" name="end" type="date" value="<?= $this->e($this->old('end', $end)) ?>"></div>
        </div>
        <p class="muted">En las bajas médicas puedes dejar «Hasta» vacío si aún no se sabe cuándo terminan.</p>
        <fieldset class="field"><legend>Medias jornadas</legend>
            <label><input type="checkbox" name="starts_at_midday" value="1"<?= $this->flag($this->old('starts_at_midday') === '1', ' checked') ?>> Empiezo a mediodía (el primer día solo cuenta media jornada)</label>
            <label><input type="checkbox" name="ends_at_midday" value="1"<?= $this->flag($this->old('ends_at_midday') === '1', ' checked') ?>> Termino a mediodía (el último día solo cuenta media jornada)</label>
        </fieldset>
        <fieldset class="field" id="kinship-box" hidden><legend>Parentesco</legend>
            <p class="notice">Este permiso debe iniciarse en las <?= (int) $bereavementDeadlineWeeks ?> semanas siguientes al hecho que lo causa.</p>
            <label for="kinship">Parentesco con la persona afectada</label>
            <select id="kinship" name="kinship">
                <option value="">Elige…</option>
                <?php foreach ($kinships as $kinship) : ?>
                    <option value="<?= $this->e($kinship->value) ?>"<?= $this->flag($this->old('kinship') === $kinship->value, ' selected') ?>><?= $this->e($kinship->label()) ?></option>
                <?php endforeach; ?>
            </select>
            <label><input type="checkbox" name="with_travel" value="1"<?= $this->flag($this->old('with_travel') === '1', ' checked') ?>> Hay desplazamiento</label>
        </fieldset>
        <div class="field"><label for="reason">Motivo (opcional)</label>
            <textarea id="reason" name="reason" rows="3"><?= $this->e($this->old('reason')) ?></textarea></div>
        <p class="muted">Para bajas médicas no escribas ningún diagnóstico: solo guardamos el tipo y las fechas.</p>
        <button class="button button--block" type="submit"><?= $people === null ? 'Enviar solicitud' : 'Registrar' ?></button>
    </form>
</section>
<script src="<?= $this->asset('/assets/js/absence-form.js') ?>"></script>
