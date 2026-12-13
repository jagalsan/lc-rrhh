<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var \LaCochera\Identity\Domain\User $user
 * @var \LaCochera\Shared\Domain\Period $period
 * @var \LaCochera\TimeTracking\Domain\TimeSummary $summary
 */
?>
<section class="card">
    <h1>Mi jornada</h1>
    <?= $this->partial('time/_period_nav', ['period' => $period, 'path' => '/time', 'extra' => []]) ?>
    <?= $this->partial('time/_days', ['summary' => $summary, 'now' => $now, 'showExpected' => $user->tracksTime]) ?>
    <p><a href="/time/past">Registrar jornada pasada</a> · <a href="/record">Ver todo mi registro</a></p>
</section>
