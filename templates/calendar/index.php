<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var \LaCochera\Identity\Domain\User $user
 * @var list<\LaCochera\Identity\Domain\User> $people
 * @var list<\LaCochera\Absences\Domain\AbsenceType> $types
 */
?>
<section class="card">
    <h1>Calendario del equipo</h1>
    <p class="muted">Selecciona un rango de días para pedir una ausencia. Las pendientes aparecen con borde discontinuo.</p>
    <form class="filters" id="calendar-filters" onsubmit="return false">
        <div class="field"><label for="filter-user">Persona</label>
            <select id="filter-user"><option value="">Todas</option>
                <?php foreach ($people as $person) : ?><option value="<?= (int) $person->id ?>"><?= $this->e($person->name) ?></option><?php endforeach; ?>
            </select></div>
        <div class="field"><label for="filter-type">Tipo</label>
            <select id="filter-type"><option value="">Todos</option>
                <?php foreach ($types as $type) : ?><option value="<?= (int) $type->id ?>"><?= $this->e($type->name) ?></option><?php endforeach; ?>
            </select></div>
        <a class="button" href="/absences/new"><?= $this->icon('plus') ?> Pedir ausencia</a>
        <?php if ($user->isAdmin()) : ?><a class="button button--outline" href="/admin/absences/new">Registrar a otra persona</a><?php endif; ?>
    </form>
    <div id="calendar" data-events-url="/calendar/events" data-new-url="<?= $user->isAdmin() ? '/absences/new' : '/absences/new' ?>"></div>
</section>
<link rel="stylesheet" href="<?= $this->asset('/assets/css/calendar.css') ?>">
<script src="<?= $this->asset('/assets/vendor/fullcalendar/index.global.min.js') ?>"></script>
<script src="<?= $this->asset('/assets/vendor/fullcalendar/es.global.min.js') ?>"></script>
<script src="<?= $this->asset('/assets/js/calendar.js') ?>"></script>
