<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var list<\LaCochera\Projects\Domain\Project> $projects
 * @var int|null $editing
 */
$current = null;
foreach ($projects as $p) {
    if ($p->id === $editing) {
        $current = $p;
    }
}
?>
<section class="card">
    <h1>Proyectos</h1>
    <div class="table-wrap">
    <table>
        <thead><tr><th scope="col">Proyecto</th><th scope="col">Cliente</th><th scope="col">Tarifa €/h</th><th scope="col">Tipo</th><th scope="col">Activo</th><th scope="col"><span class="visually-hidden">Acciones</span></th></tr></thead>
        <tbody>
        <?php foreach ($projects as $project) : ?>
            <tr>
                <th scope="row"><span class="project-dot" style="background: <?= $this->e($project->color) ?>"></span><?= $this->e($project->name) ?></th>
                <td><?= $this->e($project->clientName) ?></td>
                <td><?= $project->hourlyRateCents === null ? ($project->monthlyFeeCents === null ? '—' : $this->e($this->euros($project->monthlyFeeCents)) . '/mes') : $this->e($this->euros($project->hourlyRateCents)) ?></td>
                <td><?= $project->internal ? 'Interno' : 'Cliente' ?></td>
                <td><?= $project->active ? 'Sí' : 'No' ?></td>
                <td><a class="button button--link" href="/admin/projects?id=<?= (int) $project->id ?>">Editar</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if ($projects === []) : ?><tr><td colspan="6">Sin proyectos. Crea el primero abajo.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
    <h2><?= $current === null ? 'Nuevo proyecto' : 'Editar ' . $this->e($current->name) ?></h2>
    <form method="post" action="/admin/projects" class="filters">
        <?= $this->csrfField() ?>
        <input type="hidden" name="id" value="<?= (int) ($current?->id ?? 0) ?>">
        <div class="field"><label for="name">Nombre</label><input id="name" name="name" type="text" value="<?= $this->e($this->old('name', $current?->name ?? '')) ?>" required></div>
        <div class="field"><label for="client_name">Cliente</label><input id="client_name" name="client_name" type="text" value="<?= $this->e($this->old('client_name', $current?->clientName ?? '')) ?>"></div>
        <div class="field"><label for="color">Color</label><input id="color" name="color" type="color" value="<?= $this->e($this->old('color', $current?->color ?? '#FF3D00')) ?>"></div>
        <div class="field"><label for="hourly_rate">Tarifa €/h (si se cobra por horas)</label><input id="hourly_rate" name="hourly_rate" type="text" inputmode="decimal" value="<?= $this->e($this->old('hourly_rate', $current?->hourlyRateCents === null ? '' : $this->days($current->hourlyRateCents / 100))) ?>"></div>
        <div class="field"><label for="monthly_fee">Fee mensual en € (si cobra cuota fija)</label><input id="monthly_fee" name="monthly_fee" type="text" inputmode="decimal" value="<?= $this->e($this->old('monthly_fee', $current?->monthlyFeeCents === null ? '' : $this->days($current->monthlyFeeCents / 100))) ?>"></div>
        <div class="field"><label for="sort_order">Orden</label><input id="sort_order" name="sort_order" type="number" value="<?= $this->e($this->old('sort_order', (string) ($current?->sortOrder ?? 0))) ?>"></div>
        <label><input type="checkbox" name="internal" value="1"<?= $this->flag($this->old('internal', ($current?->internal ?? false) ? '1' : '0') === '1', ' checked') ?>> Interno (La Cochera)</label>
        <label><input type="checkbox" name="active" value="1"<?= $this->flag($this->old('active', ($current?->active ?? true) ? '1' : '0') === '1', ' checked') ?>> Activo</label>
        <button class="button" type="submit">Guardar</button>
        <?php if ($current !== null) : ?><a class="button button--link" href="/admin/projects">Cancelar</a><?php endif; ?>
    </form>
</section>
