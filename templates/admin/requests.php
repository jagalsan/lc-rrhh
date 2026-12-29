<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var list<\LaCochera\Absences\Domain\AbsenceListItem> $absences
 * @var list<\LaCochera\TimeTracking\Domain\TimeEntry> $entries
 * @var list<\LaCochera\TimeTracking\Domain\CorrectionRequest> $corrections
 * @var array<int, string> $names
 */
$total = count($absences) + count($entries) + count($corrections);
$decisionForm = function (string $action, int $id, string $noteId, string $label, array $buttons): void {
    echo '<form method="post" action="' . $this->e($action) . '" class="decision-form">'
        . $this->csrfField()
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<label class="visually-hidden" for="' . $noteId . '">Nota</label>'
        . '<input id="' . $noteId . '" name="note" type="text" placeholder="Nota">'
        . '<span class="decision-form__buttons">';
    foreach ($buttons as [$value, $text, $class]) {
        echo '<button class="button ' . $this->e($class) . '" name="decision" value="' . $this->e($value) . '" type="submit">' . $this->e($text) . '</button>';
    }
    echo '</span></form>';
};
?>
<section class="card">
    <h1>Solicitudes pendientes</h1>
    <?php if ($total === 0) : ?>
        <p class="empty-state">Nada pendiente de revisar. Todo el mundo sabe cuándo se va de vacaciones.</p>
    <?php else : ?>
        <p class="muted"><?= $total ?> pendientes en total.</p>
    <?php endif; ?>

    <?php if ($absences !== []) : ?>
    <h2>Ausencias <span class="section-count"><?= count($absences) ?></span></h2>
    <div class="table-wrap">
    <table>
        <thead><tr><th scope="col">Persona</th><th scope="col">Tipo</th><th scope="col">Fechas</th><th scope="col">Días</th><th scope="col">Motivo</th><th scope="col">Decisión</th></tr></thead>
        <tbody>
        <?php foreach ($absences as $item) : $absence = $item->absence; ?>
            <tr>
                <th scope="row"><?= $this->e($item->userName) ?></th>
                <td><?= $this->e($item->type->name) ?><?= $absence->hasCancellationRequest() ? ' <span class="badge badge--warn">pide cancelar</span>' : '' ?></td>
                <td class="num"><?= $this->e($this->date($absence->range->start)) ?><?= $absence->range->end === null ? ' → sin fin' : ' – ' . $this->e($this->date($absence->range->end)) ?></td>
                <td class="num"><?= $this->e($this->days($absence->days)) ?></td>
                <td class="cell-note"><?= $this->e($absence->reason) ?><?= $absence->kinship !== null ? ' <small>(' . $this->e($this->label($absence->kinship)) . ')</small>' : '' ?></td>
                <td>
                    <?php if ($absence->hasCancellationRequest()) : ?>
                        <?php $decisionForm('/admin/absences/decide', $absence->id, 'note-a-' . $absence->id, 'Nota', [
                            ['cancel_approve', 'Aceptar cancelación', 'button--small'],
                            ['cancel_reject', 'Mantener', 'button--small button--ghost'],
                        ]); ?>
                    <?php else : ?>
                        <?php $decisionForm('/admin/absences/decide', $absence->id, 'note-a-' . $absence->id, 'Nota', [
                            ['approve', 'Aprobar', 'button--small'],
                            ['reject', 'Rechazar', 'button--small button--ghost'],
                        ]); ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>

    <?php if ($corrections !== []) : ?>
    <h2>Correcciones de fichajes <span class="section-count"><?= count($corrections) ?></span></h2>
    <div class="table-wrap">
    <table>
        <thead><tr><th scope="col">Persona</th><th scope="col">Propone</th><th scope="col">Motivo</th><th scope="col">Decisión</th></tr></thead>
        <tbody>
        <?php foreach ($corrections as $correction) : ?>
            <tr>
                <th scope="row"><?= $this->e($names[$correction->requestedBy] ?? 'Persona') ?></th>
                <td class="num"><?= $this->e($correction->proposedStart->format('d/m/Y')) ?> · <?= $this->e($this->time($correction->proposedStart)) ?>–<?= $this->e($this->time($correction->proposedEnd)) ?> · pausa <?= (int) $correction->proposedBreakMinutes ?> min · <?= $this->e($this->label($correction->proposedMode)) ?> <a href="/time/entry?id=<?= (int) $correction->entryId ?>">ver fichaje</a></td>
                <td class="cell-note"><?= $this->e($correction->reason) ?></td>
                <td>
                    <?php $decisionForm('/admin/time/correction/decide', $correction->id, 'note-c-' . $correction->id, 'Nota', [
                        ['approve', 'Aprobar', 'button--small'],
                        ['reject', 'Rechazar', 'button--small button--ghost'],
                    ]); ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>

    <?php if ($entries !== []) : ?>
    <h2>Jornadas registradas a posteriori <span class="section-count"><?= count($entries) ?></span></h2>
    <div class="table-wrap">
    <table>
        <thead><tr><th scope="col">Persona</th><th scope="col">Jornada</th><th scope="col">Motivo</th><th scope="col">Decisión</th></tr></thead>
        <tbody>
        <?php foreach ($entries as $entry) : ?>
            <tr>
                <th scope="row"><?= $this->e($names[$entry->userId] ?? 'Persona') ?></th>
                <td class="num"><?= $this->e($this->date($entry->workDate)) ?> · <?= $this->e($this->time($entry->startedAt)) ?>–<?= $this->e($this->time($entry->endedAt)) ?> · pausa <?= (int) $entry->breakMinutes ?> min · <?= $this->e($this->label($entry->mode)) ?> <a href="/time/entry?id=<?= (int) $entry->id ?>">ver detalle</a></td>
                <td class="cell-note"><?= $this->e($entry->note) ?></td>
                <td>
                    <?php $decisionForm('/admin/time/decide', $entry->id, 'note-t-' . $entry->id, 'Nota', [
                        ['approve', 'Aprobar', 'button--small'],
                        ['reject', 'Rechazar', 'button--small button--ghost'],
                    ]); ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>
</section>
