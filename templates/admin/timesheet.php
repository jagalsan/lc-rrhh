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
    <form method="get" action="/admin/time" class="filters">
        <div class="field"><label for="user">Persona</label>
            <select id="user" name="user">
                <?php foreach ($people as $candidate) : ?>
                    <option value="<?= (int) $candidate->id ?>"<?= $this->flag($candidate->id === $personId, ' selected') ?>><?= $this->e($candidate->name) ?></option>
                <?php endforeach; ?>
            </select></div>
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
    <p><a href="/admin/export?user=<?= (int) $personId ?>&amp;from=<?= $this->e($period->from->toString()) ?>&amp;to=<?= $this->e($period->to->toString()) ?>&amp;format=csv">Exportar CSV</a> ·
       <a href="/admin/export?user=<?= (int) $personId ?>&amp;from=<?= $this->e($period->from->toString()) ?>&amp;to=<?= $this->e($period->to->toString()) ?>&amp;format=pdf">Exportar PDF</a></p>
</section>
