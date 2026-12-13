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
        <tr>
            <th scope="row"><?= $this->e($this->date($day->date)) ?></th>
            <td>
                <?php foreach ($day->entries as $entry) : ?>
                    <div>
                        <a href="/time/entry?id=<?= (int) $entry->id ?>"><?= $this->e($this->time($entry->startedAt)) ?>–<?= $entry->endedAt === null ? '…' : $this->e($this->time($entry->endedAt)) ?></a>
                        · <?= $this->e($this->label($entry->mode)) ?>
                        <?php if ($entry->breakMinutes > 0) : ?>· pausa <?= (int) $entry->breakMinutes ?> min<?php endif; ?>
                        <?php if (!$entry->countsTowardsHours()) : ?><span class="badge"><?= $this->e($this->label($entry->status)) ?></span><?php endif; ?>
                    </div>
                <?php endforeach; ?>
                <?php if ($day->entries === []) : ?><span class="muted">Sin fichajes</span><?php endif; ?>
            </td>
            <td><?= $this->e($this->minutes($day->workedMinutes)) ?></td>
            <?php if ($showExpected) : ?><td><?= $this->e($this->minutes($day->expectedMinutes)) ?></td><?php endif; ?>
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
