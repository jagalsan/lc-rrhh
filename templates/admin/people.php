<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var list<\LaCochera\Identity\Domain\User> $people
 */
?>
<section class="card">
    <h1>Personas</h1>
    <p><a class="button" href="/admin/people/edit"><?= $this->icon('plus') ?> Añadir persona</a></p>
    <div class="table-wrap">
    <table>
        <thead><tr><th scope="col">Nombre</th><th scope="col">Usuario</th><th scope="col">Rol</th><th scope="col">Relación</th><th scope="col">Control horario</th><th scope="col">Estado</th></tr></thead>
        <tbody>
        <?php foreach ($people as $person) : ?>
            <tr>
                <th scope="row"><a href="/admin/people/edit?id=<?= (int) $person->id ?>"><?= $this->e($person->name) ?></a></th>
                <td><?= $this->e($person->username) ?></td>
                <td><?= $this->e($this->label($person->role)) ?></td>
                <td><?= $this->e($this->label($person->relationship)) ?></td>
                <td><?= $person->tracksTime ? 'Sí' : 'No' ?></td>
                <td><?= $person->active ? ($person->passwordHash === null ? 'Sin acceso aún' : 'Activa') : 'De baja' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</section>
