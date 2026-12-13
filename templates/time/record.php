<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var list<\LaCochera\TimeTracking\Domain\TimeEntry> $entries
 * @var int $page
 * @var int $pages
 */
?>
<section class="card">
    <h1>Mi registro completo</h1>
    <p>Todos tus fichajes, incluidos los pendientes y rechazados. Para pedir acceso o rectificación, escribe a <a href="mailto:rrhh@lacocherastudio.com">rrhh@lacocherastudio.com</a>.</p>
    <div class="table-wrap">
    <table>
        <thead><tr><th scope="col">Fecha</th><th scope="col">Horario</th><th scope="col">Pausa</th><th scope="col">Modalidad</th><th scope="col">Estado</th></tr></thead>
        <tbody>
        <?php foreach ($entries as $entry) : ?>
            <tr>
                <th scope="row"><a href="/time/entry?id=<?= (int) $entry->id ?>"><?= $this->e($this->date($entry->workDate)) ?></a></th>
                <td><?= $this->e($this->time($entry->startedAt)) ?>–<?= $entry->endedAt === null ? '…' : $this->e($this->time($entry->endedAt)) ?></td>
                <td><?= (int) $entry->breakMinutes ?> min</td>
                <td><?= $this->e($this->label($entry->mode)) ?></td>
                <td><?= $this->e($this->label($entry->status)) ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if ($entries === []) : ?><tr><td colspan="5">Aún no hay fichajes. Cuando ficheres, aparecerán aquí.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
    <nav class="period-nav" aria-label="Paginación">
        <?php if ($page > 1) : ?><a class="button button--outline" href="/record?page=<?= $page - 1 ?>">&larr; Más recientes</a><?php else : ?><span></span><?php endif; ?>
        <span>Página <?= $page ?> de <?= $pages ?></span>
        <?php if ($page < $pages) : ?><a class="button button--outline" href="/record?page=<?= $page + 1 ?>">Más antiguos &rarr;</a><?php else : ?><span></span><?php endif; ?>
    </nav>
</section>
