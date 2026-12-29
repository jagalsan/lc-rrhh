<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var list<\LaCochera\Identity\Domain\User> $people
 * @var int $personId
 * @var \LaCochera\Shared\Domain\Period $period
 * @var \LaCochera\TimeTracking\Domain\TimeSummary $summary
 * @var \DateTimeImmutable $now
 */
$person = null;
foreach ($people as $candidate) {
    if ($candidate->id === $personId) {
        $person = $candidate;
    }
}
?>
<section class="card">
    <h1>Fichajes</h1>
    <nav class="chip-row" aria-label="Persona">
        <?php foreach ($people as $candidate) : ?>
            <a class="chip<?= $candidate->id === $personId ? ' is-active' : '' ?>" href="<?= $this->e($this->url('/admin/time', ['user' => $candidate->id, 'period' => $period->kind, 'date' => $period->anchor->toString()])) ?>"<?= $this->flag($candidate->id === $personId, ' aria-current="true"') ?>><?= $this->e($candidate->name) ?><?= $candidate->active ? '' : ' (baja)' ?></a>
        <?php endforeach; ?>
    </nav>
    <form method="get" action="/admin/time" class="filters">
        <input type="hidden" name="user" value="<?= (int) $personId ?>">
        <div class="field"><label for="period">Periodo</label>
            <select id="period" name="period">
                <?php foreach (['day' => 'Día', 'week' => 'Semana', 'month' => 'Mes'] as $kind => $label) : ?>
                    <option value="<?= $kind ?>"<?= $this->flag($period->kind === $kind, ' selected') ?>><?= $label ?></option>
                <?php endforeach; ?>
            </select></div>
        <div class="field"><label for="date">Fecha</label><input id="date" name="date" type="date" value="<?= $this->e($period->anchor->toString()) ?>"></div>
        <button class="button" type="submit">Ver</button>
    </form>
    <?= $this->partial('time/_period_nav', ['period' => $period, 'path' => '/admin/time', 'extra' => ['user' => $personId]]) ?>
    <?php if ($person !== null && !$person->tracksTime) : ?>
        <p class="notice"><?= $this->e($person->name) ?> no tiene activado el control horario: no se calculan horas esperadas ni incidencias.</p>
    <?php endif; ?>
    <?= $this->partial('time/_days', ['summary' => $summary, 'now' => $now, 'showExpected' => $person !== null && $person->tracksTime]) ?>
    <p><a href="/export?user=<?= (int) $personId ?>&amp;from=<?= $this->e($period->from->toString()) ?>&amp;to=<?= $this->e($period->to->toString()) ?>&amp;format=csv">Exportar CSV</a> ·
       <a href="/export?user=<?= (int) $personId ?>&amp;from=<?= $this->e($period->from->toString()) ?>&amp;to=<?= $this->e($period->to->toString()) ?>&amp;format=pdf">Exportar PDF</a></p>
</section>
