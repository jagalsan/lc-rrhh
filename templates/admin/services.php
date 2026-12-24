<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var list<\LaCochera\Projects\Domain\Service> $services
 * @var int|null $editing
 */
$current = null;
foreach ($services as $s) {
    if ($s->id === $editing) {
        $current = $s;
    }
}
?>
<section class="card">
    <h1>Servicios</h1>
    <p class="muted">Líneas de trabajo a las que se imputan las horas dentro de cada proyecto (SEO, Ads, web, RRSS…).</p>
    <div class="table-wrap">
    <table>
        <thead><tr><th scope="col">Servicio</th><th scope="col">Orden</th><th scope="col">Activo</th><th scope="col"><span class="visually-hidden">Acciones</span></th></tr></thead>
        <tbody>
        <?php foreach ($services as $service) : ?>
            <tr>
                <th scope="row"><?= $this->e($service->name) ?></th>
                <td><?= (int) $service->sortOrder ?></td>
                <td><?= $service->active ? 'Sí' : 'No' ?></td>
                <td><a class="button button--link" href="/admin/services?id=<?= (int) $service->id ?>">Editar</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if ($services === []) : ?><tr><td colspan="4">Sin servicios.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
    <h2><?= $current === null ? 'Nuevo servicio' : 'Editar ' . $this->e($current->name) ?></h2>
    <form method="post" action="/admin/services" class="filters">
        <?= $this->csrfField() ?>
        <input type="hidden" name="id" value="<?= (int) ($current?->id ?? 0) ?>">
        <div class="field"><label for="name">Nombre</label><input id="name" name="name" type="text" value="<?= $this->e($this->old('name', $current?->name ?? '')) ?>" required></div>
        <div class="field"><label for="sort_order">Orden</label><input id="sort_order" name="sort_order" type="number" value="<?= $this->e($this->old('sort_order', (string) ($current?->sortOrder ?? 0))) ?>"></div>
        <label><input type="checkbox" name="active" value="1"<?= $this->flag($this->old('active', ($current?->active ?? true) ? '1' : '0') === '1', ' checked') ?>> Activo</label>
        <button class="button" type="submit">Guardar</button>
        <?php if ($current !== null) : ?><a class="button button--link" href="/admin/services">Cancelar</a><?php endif; ?>
    </form>
</section>
