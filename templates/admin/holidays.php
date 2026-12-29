<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var int $year
 * @var list<\LaCochera\Absences\Domain\Holiday> $holidays
 * @var list<\LaCochera\Absences\Domain\HolidayScope> $scopes
 */
?>
<section class="card">
    <h1>Festivos <?= (int) $year ?></h1>
    <p><a href="/admin/holidays?year=<?= $year - 1 ?>">&larr; <?= $year - 1 ?></a> · <a href="/admin/holidays?year=<?= $year + 1 ?>"><?= $year + 1 ?> &rarr;</a></p>
    <div class="table-wrap">
    <table>
        <thead><tr><th scope="col">Fecha</th><th scope="col">Festivo</th><th scope="col">Ámbito</th><th scope="col"><span class="visually-hidden">Acciones</span></th></tr></thead>
        <tbody>
        <?php foreach ($holidays as $holiday) : ?>
            <tr>
                <th scope="row"><?= $this->e($this->date($holiday->date)) ?></th>
                <td><?= $this->e($holiday->name) ?></td>
                <td><?= $this->e($this->label($holiday->scope)) ?></td>
                <td><form method="post" action="/admin/holidays/remove"><?= $this->csrfField() ?>
                    <input type="hidden" name="id" value="<?= (int) $holiday->id ?>"><input type="hidden" name="year" value="<?= (int) $year ?>">
                    <button class="button button--link" type="submit">Quitar</button></form></td>
            </tr>
        <?php endforeach; ?>
        <?php if ($holidays === []) : ?><tr><td colspan="4">Ningún festivo cargado este año. Toca mirar el BOE y el BOJA.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
    <h2>Añadir festivo</h2>
    <form method="post" action="/admin/holidays" class="filters">
        <?= $this->csrfField() ?>
        <div class="field"><label for="date">Fecha</label><input id="date" name="date" type="date" required></div>
        <div class="field"><label for="name">Nombre</label><input id="name" name="name" type="text" required></div>
        <div class="field"><label for="scope">Ámbito</label>
            <select id="scope" name="scope"><?php foreach ($scopes as $scope) : ?><option value="<?= $this->e($scope->value) ?>"><?= $this->e($this->label($scope)) ?></option><?php endforeach; ?></select></div>
        <button class="button" type="submit">Añadir</button>
    </form>
</section>
