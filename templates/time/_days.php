<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var \LaCochera\TimeTracking\Domain\TimeSummary $summary
 * @var \DateTimeImmutable $now
 * @var bool $showExpected
 */
?>
<div class="table-wrap">
<table>
    <thead>
        <tr><th scope="col">Día</th><th scope="col">Fichajes</th><th scope="col">Trabajado</th><?php if ($showExpected) : ?><th scope="col">Esperado</th><?php endif; ?></tr>
    </thead>
    <tbody>
    <?php foreach ($summary->days as $day) : ?>
        <tr<?= $this->flag($day->date->isWeekend(), ' class="row-weekend"') ?>>
            <th scope="row"><span class="day-cell"><span class="day-cell__weekday"><?= $this->e($this->weekday($day->date)) ?></span><?= $this->e($this->date($day->date)) ?></span></th>
            <td>
                <?php foreach ($day->entries as $entry) : ?>
                    <span class="punch">
                        <a href="/time/entry?id=<?= (int) $entry->id ?>"><?= $this->e($this->time($entry->startedAt)) ?>–<?= $entry->endedAt === null ? '…' : $this->e($this->time($entry->endedAt)) ?></a>
                        <span class="muted"><?= $this->e($this->label($entry->mode)) ?><?php if ($entry->breakMinutes > 0) : ?> · pausa <?= (int) $entry->breakMinutes ?> min<?php endif; ?></span>
                        <?php if (!$entry->countsTowardsHours()) : ?><?= $this->badge($entry->status) ?><?php endif; ?>
                    </span>
                <?php endforeach; ?>
                <?php if ($day->entries === []) : ?><span class="muted">Sin fichajes</span><?php endif; ?>
            </td>
            <td class="num"><?= $this->e($this->minutes($day->workedMinutes)) ?></td>
            <?php if ($showExpected) : ?><td class="num"><?= $this->e($this->minutes($day->expectedMinutes)) ?></td><?php endif; ?>
        </tr>
    <?php endforeach; ?>
    <?php if ($summary->days === []) : ?>
        <tr><td colspan="4">Nada que mostrar en este periodo. Ni un fichaje, ni una queja.</td></tr>
    <?php endif; ?>
    </tbody>
    <tfoot>
        <tr><th scope="row" colspan="2">Total</th><td><?= $this->e($this->minutes($summary->workedMinutes())) ?></td><?php if ($showExpected) : ?><td><?= $this->e($this->minutes($summary->expectedMinutes())) ?></td><?php endif; ?></tr>
    </tfoot>
</table>
</div>
