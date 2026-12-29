<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var \LaCochera\Shared\Domain\Period $period
 * @var string $path
 * @var array<string, scalar|null> $extra
 */
?>
<nav class="period-nav" aria-label="Periodo">
    <a class="button button--outline" href="<?= $this->e($this->url($path, $extra + ['period' => $period->kind, 'date' => $period->previous()->anchor->toString()])) ?>">&larr; Anterior</a>
    <strong><?= $this->e($period->label()) ?></strong>
    <a class="button button--outline" href="<?= $this->e($this->url($path, $extra + ['period' => $period->kind, 'date' => $period->next()->anchor->toString()])) ?>">Siguiente &rarr;</a>
</nav>
<p>
    <?php foreach (['week' => 'Semana', 'month' => 'Mes'] + ($path === '/time' ? [] : ['day' => 'Día']) as $kind => $label) : ?>
        <a href="<?= $this->e($this->url($path, $extra + ['period' => $kind, 'date' => $period->anchor->toString()])) ?>"<?= $this->flag($period->kind === $kind, ' aria-current="true"') ?>><?= $this->e($label) ?></a>
    <?php endforeach; ?>
</p>
