<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var \LaCochera\Identity\Domain\User $user
 * @var \LaCochera\Shared\Domain\LocalDate $week
 * @var array<string, list<\LaCochera\TimeTracking\Domain\TimeEntry>> $byDay
 * @var \LaCochera\Shared\Domain\LocalDate $today
 * @var \DateTimeImmutable $now
 */
$modeNames = ['office' => 'Oficina', 'remote' => 'Teletrabajo'];
?>
<section class="card">
    <h1>Mi semana</h1>
    <nav class="period-nav" aria-label="Semana">
        <a class="button button--outline" href="<?= $this->e($this->url('/time/week', ['date' => $week->addDays(-7)->toString()])) ?>">&larr; Anterior</a>
        <strong>Semana del <?= $this->e($week->display()) ?></strong>
        <a class="button button--outline" href="<?= $this->e($this->url('/time/week', ['date' => $week->addDays(7)->toString()])) ?>">Siguiente &rarr;</a>
    </nav>
    <p class="muted">Para una jornada partida (por ejemplo, 8:00–14:00 y 15:00–18:00) anota inicio 8:00, fin 18:00 y 60 minutos de pausa. Modificar un fichaje existente exige marcar la incidencia y explicar el motivo; todo cambio queda en la auditoría.</p>
    <div class="table-wrap">
    <table>
        <thead><tr><th scope="col">Día</th><th scope="col">Fichajes</th><th scope="col">Trabajado</th><th scope="col"><span class="visually-hidden">Acciones</span></th></tr></thead>
        <tbody>
        <?php foreach ($week->through($week->endOfWeek()) as $day) : $entries = $byDay[$day->toString()] ?? []; ?>
            <tr<?= $day->isWeekend() ? ' class="row-weekend"' : '' ?>>
                <td class="day-cell"><span class="day-cell__weekday"><?= $this->e($this->weekday($day)) ?></span><strong><?= $this->e($day->display()) ?></strong></td>
                <td>
                    <?php if ($entries === []) : ?>
                        <span class="muted">Sin fichaje</span>
                    <?php endif; ?>
                    <?php foreach ($entries as $entry) : ?>
                        <span class="punch">
                            <a href="/time/entry?id=<?= (int) $entry->id ?>"><?= $this->e($entry->startedAt->format('H:i')) ?>–<?= $entry->endedAt === null ? 'abierta' : $this->e($entry->endedAt->format('H:i')) ?></a>
                            <?php if ($entry->breakMinutes > 0) : ?><small><?= $entry->breakMinutes ?> min pausa</small><?php endif; ?>
                            <small><?= $this->e($modeNames[$entry->mode->value] ?? $entry->mode->value) ?></small>
                            <?= $this->badge($entry->status) ?>
                        </span>
                    <?php endforeach; ?>
                </td>
                <td class="num">
                    <?php $total = array_sum(array_map(static fn ($e) => $e->workedMinutes($now), $entries)); ?>
                    <?= $total > 0 ? $this->e($this->minutes($total)) : '' ?>
                </td>
                <td class="num">
                    <?php foreach ($entries as $entry) : ?>
                        <button class="button button--small button--ghost" type="button"
                            data-entry="<?= (int) $entry->id ?>"
                            data-date="<?= $this->e($day->toString()) ?>"
                            data-date-label="<?= $this->e($this->weekday($day) . ' ' . $day->display()) ?>"
                            data-start="<?= $this->e($entry->startedAt->format('H:i')) ?>"
                            data-end="<?= $entry->endedAt === null ? '' : $this->e($entry->endedAt->format('H:i')) ?>"
                            data-break="<?= (int) $entry->breakMinutes ?>"
                            data-mode="<?= $this->e($entry->mode->value) ?>">Editar</button>
                    <?php endforeach; ?>
                    <?php if ($entries === [] && !$day->isAfter($today)) : ?>
                        <button class="button button--small" type="button"
                            data-entry=""
                            data-date="<?= $this->e($day->toString()) ?>"
                            data-date-label="<?= $this->e($this->weekday($day) . ' ' . $day->display()) ?>"
                            data-start="" data-end="" data-break="0" data-mode="office">Añadir</button>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <p><a href="/time">Volver a mi jornada</a> · <a href="/record">Ver todo mi registro</a></p>
</section>

<dialog id="week-modal" class="modal">
    <form method="post" action="/time/week" class="form" id="week-form">
        <?= $this->csrfField() ?>
        <input type="hidden" name="entry_id" id="wm-entry">
        <input type="hidden" name="date" id="wm-date">
        <h2 id="wm-title">Fichaje del <span id="wm-day"></span></h2>
        <div class="field"><label for="wm-start">Hora de inicio</label><input type="time" id="wm-start" name="start" required></div>
        <div class="field"><label for="wm-end">Hora de fin</label><input type="time" id="wm-end" name="end" required></div>
        <div class="field"><label for="wm-break">Pausa en minutos</label><input type="number" id="wm-break" name="break_minutes" min="0" max="720" value="0" required></div>
        <div class="field"><label for="wm-mode">Modalidad</label>
            <select id="wm-mode" name="mode"><?php foreach ($modeNames as $value => $label) : ?><option value="<?= $this->e($value) ?>"><?= $this->e($label) ?></option><?php endforeach; ?></select>
        </div>
        <fieldset id="wm-incidence-block" hidden>
            <legend>Incidencia</legend>
            <label><input type="checkbox" id="wm-incidence" name="incidence" value="1"> Estoy corrigiendo un fichaje ya registrado</label>
            <div class="field"><label for="wm-reason">Motivo de la incidencia</label><textarea id="wm-reason" name="reason" rows="2" placeholder="Ej.: se me olvidó fichar la salida"></textarea></div>
        </fieldset>
        <div class="modal__actions">
            <button class="button" type="submit">Guardar</button>
            <button class="button button--ghost" type="button" id="wm-cancel">Cancelar</button>
        </div>
    </form>
</dialog>
<script src="<?= $this->asset('/assets/js/week.js') ?>"></script>
