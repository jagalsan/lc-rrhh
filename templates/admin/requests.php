<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var list<\LaCochera\Absences\Domain\AbsenceListItem> $absences
 * @var list<\LaCochera\TimeTracking\Domain\TimeEntry> $entries
 * @var array<int, string> $names
 */
?>
<section class="card">
    <h1>Solicitudes pendientes</h1>
    <h2>Ausencias</h2>
    <?php foreach ($absences as $item) : $absence = $item->absence; ?>
        <article class="request">
            <h3><?= $this->e($item->userName) ?> · <?= $this->e($item->type->name) ?></h3>
            <p><?= $this->e($this->date($absence->range->start)) ?><?= $absence->range->end === null ? ' → sin fecha de fin' : ' – ' . $this->e($this->date($absence->range->end)) ?>
                · <?= $this->e($this->days($absence->days)) ?> días
                <?php if ($absence->hasCancellationRequest()) : ?><strong>· pide cancelar una ausencia ya aprobada</strong><?php endif; ?></p>
            <?php if ($absence->reason !== '') : ?><p>Motivo: <?= $this->e($absence->reason) ?></p><?php endif; ?>
            <?php if ($absence->kinship !== null) : ?><p>Parentesco: <?= $this->e($this->label($absence->kinship)) ?></p><?php endif; ?>
            <form method="post" action="/admin/absences/decide" class="inline-form">
                <?= $this->csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $absence->id ?>">
                <label for="note-a-<?= (int) $absence->id ?>">Nota</label>
                <input id="note-a-<?= (int) $absence->id ?>" name="note" type="text">
                <?php if ($absence->hasCancellationRequest()) : ?>
                    <button class="button" name="decision" value="cancel_approve" type="submit">Aceptar cancelación</button>
                    <button class="button button--outline" name="decision" value="cancel_reject" type="submit">Mantener</button>
                <?php else : ?>
                    <button class="button" name="decision" value="approve" type="submit">Aprobar</button>
                    <button class="button button--outline" name="decision" value="reject" type="submit">Rechazar</button>
                <?php endif; ?>
            </form>
        </article>
    <?php endforeach; ?>
    <?php if ($absences === []) : ?><p>No hay ausencias esperando. Todo el mundo sabe cuándo se va de vacaciones.</p><?php endif; ?>

    <h2>Correcciones de fichajes</h2>
    <?php foreach ($corrections as $correction) : ?>
        <article class="request">
            <h3><?= $this->e($names[$correction->requestedBy] ?? 'Persona') ?> pide corregir un fichaje</h3>
            <p>Propone: <?= $this->e($this->time($correction->proposedStart)) ?>–<?= $this->e($this->time($correction->proposedEnd)) ?> del <?= $this->e($correction->proposedStart->format('d/m/Y')) ?>
                · pausa <?= (int) $correction->proposedBreakMinutes ?> min · <?= $this->e($this->label($correction->proposedMode)) ?><br>
                Motivo: <?= $this->e($correction->reason) ?></p>
            <form method="post" action="/admin/time/correction/decide" class="inline-form">
                <?= $this->csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $correction->id ?>">
                <label for="note-c-<?= (int) $correction->id ?>">Nota</label>
                <input id="note-c-<?= (int) $correction->id ?>" name="note" type="text">
                <button class="button" name="decision" value="approve" type="submit">Aprobar</button>
                <button class="button button--outline" name="decision" value="reject" type="submit">Rechazar</button>
                <a href="/time/entry?id=<?= (int) $correction->entryId ?>">Ver fichaje</a>
            </form>
        </article>
    <?php endforeach; ?>
    <?php if ($corrections === []) : ?><p>Ninguna corrección pendiente.</p><?php endif; ?>

    <h2>Jornadas registradas a posteriori</h2>
    <?php foreach ($entries as $entry) : ?>
        <article class="request">
            <h3><?= $this->e($names[$entry->userId] ?? 'Persona') ?> · <?= $this->e($this->date($entry->workDate)) ?></h3>
            <p><?= $this->e($this->time($entry->startedAt)) ?>–<?= $this->e($this->time($entry->endedAt)) ?> · pausa <?= (int) $entry->breakMinutes ?> min · <?= $this->e($this->label($entry->mode)) ?><br>Motivo: <?= $this->e($entry->note) ?></p>
            <form method="post" action="/admin/time/decide" class="inline-form">
                <?= $this->csrfField() ?>
                <input type="hidden" name="id" value="<?= (int) $entry->id ?>">
                <label for="note-t-<?= (int) $entry->id ?>">Nota</label>
                <input id="note-t-<?= (int) $entry->id ?>" name="note" type="text">
                <button class="button" name="decision" value="approve" type="submit">Aprobar</button>
                <button class="button button--outline" name="decision" value="reject" type="submit">Rechazar</button>
                <a href="/time/entry?id=<?= (int) $entry->id ?>">Ver detalle</a>
            </form>
        </article>
    <?php endforeach; ?>
    <?php if ($entries === []) : ?><p>Ninguna jornada por revisar.</p><?php endif; ?>
</section>
