<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var \LaCochera\Shared\Domain\LocalDate $today
 */
?>
<section class="card card--narrow">
    <h1>Registrar jornada pasada</h1>
    <p>Si olvidaste fichar, cuéntanos cómo fue tu jornada. Un admin la revisará antes de que cuente.</p>
    <form method="post" action="/time/past">
        <?= $this->csrfField() ?>
        <div class="field"><label for="date">Fecha</label>
            <input id="date" name="date" type="date" max="<?= $this->e($today->toString()) ?>" value="<?= $this->e($this->old('date')) ?>" required></div>
        <div class="field-row">
            <div class="field"><label for="start">Hora de inicio</label>
                <input id="start" name="start" type="time" value="<?= $this->e($this->old('start')) ?>" required></div>
            <div class="field"><label for="end">Hora de fin</label>
                <input id="end" name="end" type="time" value="<?= $this->e($this->old('end')) ?>" required></div>
        </div>
        <div class="field"><label for="break_minutes">Pausa (minutos)</label>
            <input id="break_minutes" name="break_minutes" type="number" min="0" step="5" value="<?= $this->e($this->old('break_minutes', '0')) ?>"></div>
        <div class="field"><label for="mode">Modalidad</label>
            <select id="mode" name="mode">
                <option value="office"<?= $this->flag($this->old('mode') !== 'remote', ' selected') ?>>Oficina</option>
                <option value="remote"<?= $this->flag($this->old('mode') === 'remote', ' selected') ?>>Teletrabajo</option>
            </select></div>
        <div class="field"><label for="reason">Motivo (obligatorio)</label>
            <textarea id="reason" name="reason" rows="3" required><?= $this->e($this->old('reason')) ?></textarea></div>
        <button class="button button--block" type="submit">Enviar para aprobación</button>
    </form>
</section>
