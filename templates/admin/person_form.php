<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var \LaCochera\Identity\Domain\User|null $person
 */
$isNew = $person === null;
$value = fn (string $key, string $fallback) => $this->e($this->old($key, $fallback));
$dayNames = [1 => 'Lunes', 2 => 'Martes', 3 => 'Miércoles', 4 => 'Jueves', 5 => 'Viernes', 6 => 'Sábado', 7 => 'Domingo'];
$workdays = $person?->workdays ?? [1, 2, 3, 4, 5];
?>
<section class="card card--narrow">
    <h1><?= $isNew ? 'Nueva persona' : $this->e($person->name) ?></h1>
    <form method="post" action="/admin/people">
        <?= $this->csrfField() ?>
        <input type="hidden" name="id" value="<?= (int) ($person?->id ?? 0) ?>">
        <div class="field"><label for="name">Nombre</label><input id="name" name="name" type="text" value="<?= $value('name', $person?->name ?? '') ?>" required></div>
        <?php if ($isNew) : ?>
            <div class="field"><label for="username">Usuario (vacío = lc.nombre)</label><input id="username" name="username" type="text" value="<?= $value('username', '') ?>" autocapitalize="none"></div>
        <?php else : ?>
            <p>Usuario: <strong><?= $this->e($person->username) ?></strong></p>
        <?php endif; ?>
        <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" value="<?= $value('email', $person?->email ?? '') ?>" required></div>
        <div class="field-row">
            <div class="field"><label for="role">Rol de acceso</label>
                <select id="role" name="role">
                    <?php foreach (\LaCochera\Identity\Domain\Role::cases() as $role) : ?>
                        <option value="<?= $this->e($role->value) ?>"<?= $this->flag($this->old('role', ($person?->role ?? \LaCochera\Identity\Domain\Role::Employee)->value) === $role->value, ' selected') ?>><?= $this->e($this->label($role)) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="field"><label for="relationship">Relación</label>
                <select id="relationship" name="relationship">
                    <?php foreach (\LaCochera\Identity\Domain\Relationship::cases() as $relationship) : ?>
                        <option value="<?= $this->e($relationship->value) ?>"<?= $this->flag($this->old('relationship', ($person?->relationship ?? \LaCochera\Identity\Domain\Relationship::Employment)->value) === $relationship->value, ' selected') ?>><?= $this->e($this->label($relationship)) ?></option>
                    <?php endforeach; ?>
                </select></div>
        </div>
        <label><input type="checkbox" name="tracks_time" value="1"<?= $this->flag($this->old('tracks_time', ($person?->tracksTime ?? true) ? '1' : '0') === '1', ' checked') ?>> Control horario obligatorio (calcula horas esperadas e incidencias)</label>
        <div class="field-row">
            <div class="field"><label for="weekly_hours">Jornada semanal (horas)</label><input id="weekly_hours" name="weekly_hours" type="text" inputmode="decimal" value="<?= $value('weekly_hours', $this->days($person?->weeklyHours ?? 40.0)) ?>"></div>
            <div class="field"><label for="vacation_days_per_year">Vacaciones al año (días naturales)</label><input id="vacation_days_per_year" name="vacation_days_per_year" type="text" inputmode="decimal" value="<?= $value('vacation_days_per_year', $this->days($person?->vacationDaysPerYear ?? 30.0)) ?>"></div>
        </div>
        <div class="field"><label for="hourly_cost">Coste por hora en € (solo socios lo ven; vacío = sin coste)</label><input id="hourly_cost" name="hourly_cost" type="text" inputmode="decimal" value="<?= $value('hourly_cost', $person?->hourlyCostCents === null ? '' : $this->days($person->hourlyCostCents / 100)) ?>"></div>
        <fieldset class="field"><legend>Días laborables</legend>
            <?php foreach ($dayNames as $number => $name) : ?>
                <label><input type="checkbox" name="workdays[]" value="<?= $number ?>"<?= $this->flag(in_array($number, $workdays, true), ' checked') ?>> <?= $name ?></label>
            <?php endforeach; ?>
        </fieldset>
        <div class="field-row">
            <div class="field"><label for="start_date">Fecha de alta</label><input id="start_date" name="start_date" type="date" value="<?= $value('start_date', $person?->startDate?->toString() ?? '') ?>"></div>
            <div class="field"><label for="end_date">Fecha de baja</label><input id="end_date" name="end_date" type="date" value="<?= $value('end_date', $person?->endDate?->toString() ?? '') ?>"></div>
        </div>
        <label><input type="checkbox" name="active" value="1"<?= $this->flag($this->old('active', ($person?->active ?? true) ? '1' : '0') === '1', ' checked') ?>> Activa (si se desmarca no puede entrar, pero se conserva su historial)</label>
        <p><button class="button" type="submit">Guardar</button> <a href="/admin/people">Volver</a></p>
    </form>
    <?= $this->partial('admin/_access_actions', ['person' => $person]) ?>
</section>
