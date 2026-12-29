<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var int $year
 * @var list<\LaCochera\Absences\Domain\AbsenceListItem> $items
 * @var \LaCochera\Absences\Domain\VacationBalance $balance
 */
?>
<section class="card">
    <h1>Mis ausencias <?= (int) $year ?></h1>
    <p>
        <a class="button" href="/absences/new"><?= $this->icon('plus') ?> Pedir ausencia</a>
        <a href="/absences?year=<?= $year - 1 ?>">&larr; <?= $year - 1 ?></a> · <a href="/absences?year=<?= $year + 1 ?>"><?= $year + 1 ?> &rarr;</a>
    </p>
    <dl class="balance">
        <div><dt>Derecho anual</dt><dd><?= $this->e($this->days($balance->entitlement)) ?></dd></div>
        <div><dt>Aprobadas</dt><dd><?= $this->e($this->days($balance->approved)) ?></dd></div>
        <div><dt>Pendientes</dt><dd><?= $this->e($this->days($balance->pending)) ?></dd></div>
        <div><dt>Disponibles</dt><dd><strong><?= $this->e($this->days($balance->available())) ?></strong></dd></div>
    </dl>
    <p class="muted">Días naturales de vacaciones. Las vacaciones no se pagan en dinero.</p>
    <div class="table-wrap">
    <table>
        <thead><tr><th scope="col">Tipo</th><th scope="col">Fechas</th><th scope="col">Días</th><th scope="col">Estado</th><th scope="col"><span class="visually-hidden">Acciones</span></th></tr></thead>
        <tbody>
        <?php foreach ($items as $item) : $absence = $item->absence; ?>
            <tr>
                <th scope="row"><span class="dot" style="background:<?= $this->e($item->type->color) ?>"></span> <?= $this->e($item->type->name) ?></th>
                <td><?= $this->e($this->date($absence->range->start)) ?><?= $absence->range->end === null ? ' → sin fecha de fin' : ' – ' . $this->e($this->date($absence->range->end)) ?></td>
                <td><?= $this->e($this->days($absence->days)) ?></td>
                <td><?= $this->badge($absence->status) ?><?= $absence->hasCancellationRequest() ? ' <span class="badge badge--warn">cancelación solicitada</span>' : '' ?>
                    <?php if ($absence->decisionNote !== '') : ?><br><span class="muted"><?= $this->e($absence->decisionNote) ?></span><?php endif; ?></td>
                <td>
                    <?php if ($absence->isActive() && !$absence->hasCancellationRequest() && ($absence->range->end === null || !$absence->range->end->isBefore(\LaCochera\Shared\Domain\LocalDate::of(new \DateTimeImmutable('today'))))) : ?>
                        <form method="post" action="/absences/cancel">
                            <?= $this->csrfField() ?>
                            <input type="hidden" name="id" value="<?= (int) $absence->id ?>">
                            <button class="button button--link" type="submit"><?= $absence->isPending() ? 'Cancelar' : 'Pedir cancelación' ?></button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if ($items === []) : ?><tr><td colspan="5">Sin ausencias este año. Las vacaciones no se piden solas.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</section>
