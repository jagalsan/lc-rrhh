<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var \LaCochera\Identity\Domain\User $user
 * @var \DateTimeImmutable $now
 * @var \LaCochera\TimeTracking\Application\ClockStatus $status
 * @var \LaCochera\Absences\Domain\VacationBalance $balance
 * @var list<\LaCochera\Shared\Domain\LocalDate> $weekDays
 * @var array<string, list<\LaCochera\TimeTracking\Domain\TimeEntry>> $weekByDay
 */
$open = $status->openEntry;
$today = \LaCochera\Shared\Domain\LocalDate::of($now);
?>
<section class="hero" aria-labelledby="clock-title">
    <h1 id="clock-title">Hola, <?= $this->e($user->name) ?></h1>
    <p class="hero__time"><?= $this->e($now->format('H:i')) ?></p>
    <p><?= $this->e($now->format('d/m/Y')) ?> · hora del servidor</p>
    <?php if ($open !== null) : ?>
        <p class="hero__status <?= $open->isOnBreak() ? 'is-break' : 'is-working' ?>">
            <?php if ($open->isOnBreak()) : ?>
                En pausa desde las <?= $this->e($this->time($open->breakStartedAt)) ?> · jornada iniciada a las <?= $this->e($this->time($open->startedAt)) ?>
            <?php else : ?>
                Trabajando desde las <?= $this->e($this->time($open->startedAt)) ?> · <?= $this->e($this->label($open->mode)) ?>
            <?php endif; ?>
        </p>
        <?php if ($status->openTooLong) : ?>
            <div class="flash flash--warning" role="alert">Tu jornada lleva abierta más de 16 horas. Pide a un admin que la corrija.</div>
        <?php endif; ?>
        <form method="post" action="/clock/out">
            <?= $this->csrfField() ?>
            <button class="button button--clock" type="submit"><?= $this->icon('stop') ?> Fichar salida</button>
        </form>
        <form method="post" action="<?= $open->isOnBreak() ? '/clock/break/end' : '/clock/break/start' ?>" class="clock__secondary">
            <?= $this->csrfField() ?>
            <button class="button button--outline" type="submit"><?= $this->icon('coffee') ?> <?= $open->isOnBreak() ? 'Terminar pausa' : 'Iniciar pausa' ?></button>
        </form>
    <?php else : ?>
        <p class="hero__status">Sin jornada abierta</p>
        <form method="post" action="/clock/in" class="clock__choices">
            <?= $this->csrfField() ?>
            <button class="button button--clock" type="submit" name="mode" value="office"><?= $this->icon('play') ?> Fichar entrada · Oficina</button>
            <button class="button button--clock button--clock-alt" type="submit" name="mode" value="remote"><?= $this->icon('play') ?> Fichar entrada · Teletrabajo</button>
        </form>
    <?php endif; ?>
    <p><a href="/time/past">¿Olvidaste fichar? Registra una jornada pasada</a></p>
</section>

<div class="grid">
    <section class="card stat-card" aria-labelledby="week-title">
        <span class="stat-card__icon"><?= $this->icon('clock') ?></span>
        <div>
            <h2 id="week-title">Esta semana</h2>
            <p class="stat"><?= $this->e($this->minutes($weekSummary->workedMinutes())) ?></p>
            <?php if ($user->tracksTime) : ?><p class="muted">de <?= $this->e($this->minutes($weekSummary->expectedMinutes())) ?> esperadas</p><?php endif; ?>
        </div>
    </section>
    <section class="card stat-card" aria-labelledby="month-title">
        <span class="stat-card__icon stat-card__icon--dark"><?= $this->icon('calendar') ?></span>
        <div>
            <h2 id="month-title">Este mes</h2>
            <p class="stat"><?= $this->e($this->minutes($monthSummary->workedMinutes())) ?></p>
            <?php if ($user->tracksTime) : ?><p class="muted">de <?= $this->e($this->minutes($monthSummary->expectedMinutes())) ?> esperadas</p><?php endif; ?>
        </div>
    </section>
    <section class="card stat-card" aria-labelledby="vac-title">
        <span class="stat-card__icon stat-card__icon--green"><?= $this->icon('sun') ?></span>
        <div>
            <h2 id="vac-title">Vacaciones <?= (int) $balance->year ?></h2>
            <p class="stat"><?= $this->e($this->days($balance->available())) ?> días</p>
            <p class="muted">de <?= $this->e($this->days($balance->entitlement)) ?> · pendientes <?= $this->e($this->days($balance->pending)) ?></p>
        </div>
    </section>
</div>

<section class="card" aria-labelledby="myweek-title">
    <div class="card__header">
        <h2 id="myweek-title">Mi semana</h2>
        <a class="button button--small button--ghost" href="/time/week">Editar semana</a>
    </div>
    <div class="week-strip">
        <?php foreach ($weekDays as $day) : $entries = $weekByDay[$day->toString()] ?? []; $minutes = array_sum(array_map(static fn ($e) => $e->workedMinutes($now), $entries)); ?>
            <a class="week-strip__day<?= $day->equals($today) ? ' is-today' : '' ?><?= $day->isWeekend() ? ' is-weekend' : '' ?>" href="/time/week?date=<?= $this->e($day->toString()) ?>">
                <span class="week-strip__weekday"><?= $this->e($this->weekday($day)) ?></span>
                <span class="week-strip__date"><?= $this->e($day->display()) ?></span>
                <?php if ($entries === []) : ?>
                    <span class="week-strip__hours muted"><?= $day->isAfter($today) ? '—' : 'sin fichaje' ?></span>
                <?php else : ?>
                    <?php foreach ($entries as $entry) : ?>
                        <span class="week-strip__hours"><?= $this->e($entry->startedAt->format('H:i')) ?>–<?= $entry->endedAt === null ? '···' : $this->e($entry->endedAt->format('H:i')) ?></span>
                    <?php endforeach; ?>
                    <span class="week-strip__total"><?= $this->e($this->minutes($minutes)) ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<?php if ($user->isAdmin()) : ?>
    <section class="card callout">
        <span class="stat-card__icon"><?= $this->icon('inbox') ?></span>
        <div>
            <?php if ($pendingRequests === 0) : ?>
                <strong>Nada pendiente de revisar.</strong> Un día tranquilo en la cochera.
            <?php else : ?>
                <strong><?= (int) $pendingRequests ?> solicitudes esperan una decisión.</strong> <a href="/admin/requests">Revisarlas</a>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>
