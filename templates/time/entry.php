<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var \LaCochera\Identity\Domain\User $user
 * @var \LaCochera\TimeTracking\Domain\TimeEntry $entry
 * @var list<\LaCochera\TimeTracking\Domain\AuditRecord> $history
 */
$fieldNames = ['work_date' => 'Fecha', 'started_at' => 'Inicio', 'ended_at' => 'Fin', 'break_minutes' => 'Pausa (min)', 'break_started_at' => 'Pausa iniciada', 'mode' => 'Modalidad', 'source' => 'Origen', 'status' => 'Estado', 'note' => 'Nota'];
$describe = static function (?array $values) use ($fieldNames): string {
    if ($values === null) {
        return '—';
    }
    $parts = [];
    foreach ($values as $key => $value) {
        $parts[] = ($fieldNames[$key] ?? $key) . ': ' . ($value === null ? '—' : (string) $value);
    }

    return implode(' · ', $parts);
};
?>
<section class="card">
    <h1>Fichaje del <?= $this->e($this->date($entry->workDate)) ?></h1>
    <p><?= $this->e($this->time($entry->startedAt)) ?>–<?= $entry->endedAt === null ? '…' : $this->e($this->time($entry->endedAt)) ?> ·
        pausa <?= (int) $entry->breakMinutes ?> min · <?= $this->e($this->label($entry->mode)) ?> · <?= $this->e($this->label($entry->status)) ?>
        <?php if ($entry->note !== '') : ?><br>Motivo: <?= $this->e($entry->note) ?><?php endif; ?></p>
</section>

<?php if (!$user->isAdmin() && $entry->userId === $user->id) : ?>
<section class="card">
    <h2>Pedir una corrección</h2>
    <?php if ($correctionPending) : ?>
        <p class="notice">Ya hay una petición de corrección pendiente para este fichaje.</p>
    <?php else : ?>
        <p>¿Algo no cuadra? Propón los valores correctos y explica el motivo. El fichaje no cambia hasta que un admin lo apruebe.<?php if ($entry->isOpen()) : ?> Como la jornada sigue abierta, la hora de fin es obligatoria para cerrarla con la hora real.<?php endif; ?></p>
        <form method="post" action="/time/correction">
            <?= $this->csrfField() ?>
            <input type="hidden" name="id" value="<?= (int) $entry->id ?>">
            <div class="field"><label for="c-date">Fecha</label>
                <input id="c-date" name="date" type="date" value="<?= $this->e($this->old('date', $entry->workDate->toString())) ?>" required></div>
            <div class="field-row">
                <div class="field"><label for="c-start">Inicio</label>
                    <input id="c-start" name="start" type="time" value="<?= $this->e($this->old('start', $entry->startedAt->format('H:i'))) ?>" required></div>
                <div class="field"><label for="c-end">Fin</label>
                    <input id="c-end" name="end" type="time" value="<?= $this->e($this->old('end', $entry->endedAt?->format('H:i') ?? '')) ?>" required></div>
            </div>
            <div class="field"><label for="c-break">Pausa (minutos)</label>
                <input id="c-break" name="break_minutes" type="number" min="0" value="<?= $this->e($this->old('break_minutes', (string) $entry->breakMinutes)) ?>"></div>
            <div class="field"><label for="c-mode">Modalidad</label>
                <select id="c-mode" name="mode">
                    <?php foreach (\LaCochera\TimeTracking\Domain\EntryMode::cases() as $mode) : ?>
                        <option value="<?= $this->e($mode->value) ?>"<?= $this->flag($this->old('mode', $entry->mode->value) === $mode->value, ' selected') ?>><?= $this->e($this->label($mode)) ?></option>
                    <?php endforeach; ?>
                </select></div>
            <div class="field"><label for="c-reason">Motivo (obligatorio)</label>
                <textarea id="c-reason" name="reason" rows="2" required><?= $this->e($this->old('reason')) ?></textarea></div>
            <button class="button" type="submit">Enviar petición</button>
        </form>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($user->isAdmin()) : ?>
<section class="card">
    <h2>Corregir fichaje</h2>
    <p>La corrección queda en la auditoría con el valor anterior, el nuevo, tu nombre y el motivo.</p>
    <form method="post" action="/admin/time/correct">
        <?= $this->csrfField() ?>
        <input type="hidden" name="id" value="<?= (int) $entry->id ?>">
        <div class="field"><label for="date">Fecha</label>
            <input id="date" name="date" type="date" value="<?= $this->e($this->old('date', $entry->workDate->toString())) ?>" required></div>
        <div class="field-row">
            <div class="field"><label for="start">Inicio</label>
                <input id="start" name="start" type="time" value="<?= $this->e($this->old('start', $entry->startedAt->format('H:i'))) ?>" required></div>
            <div class="field"><label for="end">Fin (vacío = sigue abierta)</label>
                <input id="end" name="end" type="time" value="<?= $this->e($this->old('end', $entry->endedAt?->format('H:i') ?? '')) ?>"></div>
        </div>
        <div class="field"><label for="break_minutes">Pausa (minutos)</label>
            <input id="break_minutes" name="break_minutes" type="number" min="0" value="<?= $this->e($this->old('break_minutes', (string) $entry->breakMinutes)) ?>"></div>
        <div class="field"><label for="mode">Modalidad</label>
            <select id="mode" name="mode">
                <?php foreach (\LaCochera\TimeTracking\Domain\EntryMode::cases() as $mode) : ?>
                    <option value="<?= $this->e($mode->value) ?>"<?= $this->flag($this->old('mode', $entry->mode->value) === $mode->value, ' selected') ?>><?= $this->e($this->label($mode)) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="field"><label for="reason">Motivo (obligatorio)</label>
            <textarea id="reason" name="reason" rows="2" required><?= $this->e($this->old('reason')) ?></textarea></div>
        <button class="button" type="submit">Guardar corrección</button>
    </form>
</section>
<?php endif; ?>

<section class="card">
    <h2>Historial de cambios</h2>
    <ol class="audit">
        <?php foreach ($history as $line) : ?>
            <li>
                <strong><?= $this->e($this->label($line->action)) ?></strong> · <?= $this->e($this->dateTime($line->changedAt)) ?> · por <?= $this->e($authors[$line->changedBy] ?? 'Persona desconocida') ?>
                <br><span class="muted">Motivo: <?= $this->e($line->reason) ?></span>
                <?php if ($line->old !== null) : ?><br><span class="muted">Antes: <?= $this->e($describe($line->old)) ?></span><?php endif; ?>
                <br><span class="muted">Después: <?= $this->e($describe($line->new)) ?></span>
            </li>
        <?php endforeach; ?>
    </ol>
</section>
