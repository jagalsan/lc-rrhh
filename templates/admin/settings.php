<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var \LaCochera\Notifications\Domain\NotificationSettings $settings
 */
?>
<section class="card card--narrow">
    <h1>Configuración</h1>
    <h2>Avisos automáticos</h2>
    <p class="muted">Se comprueban con la tarea programada (<code>bin/notify.php</code>) y generan una notificación en la campana y, si está activo, un email.</p>
    <form method="post" action="/admin/settings" class="form">
        <?= $this->csrfField() ?>
        <fieldset>
            <legend>Fichaje olvidado</legend>
            <label><input type="checkbox" name="missing_clock_in" value="1"<?= $this->flag($this->old('missing_clock_in', (string) (int) $settings->missingClockIn) === '1', ' checked') ?>> Avisar si no hay entrada fichada</label>
            <label>A partir de las
                <input type="number" name="missing_clock_in_hour" min="6" max="23" required value="<?= $this->e($this->old('missing_clock_in_hour', (string) $settings->missingClockInHour)) ?>">
                h (hora local)
            </label>
        </fieldset>
        <fieldset>
            <legend>Fichaje sin cerrar</legend>
            <label><input type="checkbox" name="open_entry" value="1"<?= $this->flag($this->old('open_entry', (string) (int) $settings->openEntry) === '1', ' checked') ?>> Avisar si una jornada queda abierta</label>
            <label>Cuando lleve abierta más de
                <input type="number" name="open_entry_hours" min="1" max="72" required value="<?= $this->e($this->old('open_entry_hours', (string) $settings->openEntryHours)) ?>">
                horas
            </label>
        </fieldset>
        <fieldset>
            <legend>Correo</legend>
            <label><input type="checkbox" name="emails" value="1"<?= $this->flag($this->old('emails', (string) (int) $settings->sendEmails) === '1', ' checked') ?>> Enviar también un email al empleado</label>
            <p class="muted">El correo sale por el SMTP configurado en el servidor (<code>MAIL_*</code> en <code>.env</code>).</p>
        </fieldset>
        <button class="button" type="submit">Guardar</button>
    </form>
</section>
