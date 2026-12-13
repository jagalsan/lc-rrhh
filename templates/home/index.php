<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var \LaCochera\Identity\Domain\User $user
 * @var \DateTimeImmutable $now
 * @var \LaCochera\TimeTracking\Application\ClockStatus $status
 * @var \LaCochera\Absences\Domain\VacationBalance $balance
 */
$open = $status->openEntry;
?>
<section class="card clock" aria-labelledby="clock-title">
    <h1 id="clock-title">Hola, <?= $this->e($user->name) ?></h1>
    <p class="muted">Hora del servidor: <strong><?= $this->e($now->format('H:i')) ?></strong> · <?= $this->e($now->format('d/m/Y')) ?></p>
    <?php if ($open !== null) : ?>
        <p>Jornada abierta desde las <strong><?= $this->e($this->time($open->startedAt)) ?></strong> · <?= $this->e($this->label($open->mode)) ?>
            <?php if ($open->isOnBreak()) : ?> · <strong>en pausa</strong><?php endif; ?></p>
        <?php if ($status->openTooLong) : ?>
            <div class="flash flash--warning" role="alert">Tu jornada lleva abierta más de 16 horas. Pide a un admin que la corrija.</div>
        <?php endif; ?>
        <form method="post" action="/clock/out">
            <?= $this->csrfField() ?>
            <button class="button button--clock" type="submit">Fichar salida</button>
        </form>
        <form method="post" action="<?= $open->isOnBreak() ? '/clock/break/end' : '/clock/break/start' ?>" class="clock__secondary">
            <?= $this->csrfField() ?>
            <button class="button button--outline" type="submit"><?= $open->isOnBreak() ? 'Terminar pausa' : 'Iniciar pausa' ?></button>
        </form>
    <?php else : ?>
        <p>No hay ninguna jornada abierta. ¿Dónde trabajas hoy?</p>
        <form method="post" action="/clock/in" class="clock__choices">
            <?= $this->csrfField() ?>
            <button class="button button--clock" type="submit" name="mode" value="office">Fichar entrada · Oficina</button>
            <button class="button button--clock button--clock-alt" type="submit" name="mode" value="remote">Fichar entrada · Teletrabajo</button>
        </form>
    <?php endif; ?>
    <p><a href="/time/past">¿Olvidaste fichar? Registrar jornada pasada</a></p>
</section>

<div class="grid">
    <section class="card" aria-labelledby="week-title">
        <h2 id="week-title">Esta semana</h2>
        <p class="stat"><?= $this->e($this->minutes($weekSummary->workedMinutes())) ?></p>
        <?php if ($user->tracksTime) : ?><p class="muted">de <?= $this->e($this->minutes($weekSummary->expectedMinutes())) ?> esperadas</p><?php endif; ?>
    </section>
    <section class="card" aria-labelledby="month-title">
        <h2 id="month-title">Este mes</h2>
        <p class="stat"><?= $this->e($this->minutes($monthSummary->workedMinutes())) ?></p>
        <?php if ($user->tracksTime) : ?><p class="muted">de <?= $this->e($this->minutes($monthSummary->expectedMinutes())) ?> esperadas</p><?php endif; ?>
    </section>
    <section class="card" aria-labelledby="vac-title">
        <h2 id="vac-title">Vacaciones <?= (int) $balance->year ?></h2>
        <p class="stat"><?= $this->e($this->days($balance->available())) ?> días</p>
        <p class="muted">de <?= $this->e($this->days($balance->entitlement)) ?> · aprobados <?= $this->e($this->days($balance->approved)) ?> · pendientes <?= $this->e($this->days($balance->pending)) ?></p>
    </section>
</div>

<?php if ($user->isAdmin()) : ?>
    <section class="card">
        <h2>Pendiente de revisar</h2>
        <?php if ($pendingRequests === 0) : ?>
            <p>Nada pendiente. Un día tranquilo en la cochera.</p>
        <?php else : ?>
            <p><a href="/admin/requests"><?= (int) $pendingRequests ?> solicitudes esperan una decisión</a>.</p>
        <?php endif; ?>
    </section>
<?php endif; ?>
