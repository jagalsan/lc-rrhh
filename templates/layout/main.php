<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var \LaCochera\Identity\Domain\User|null $user
 * @var string $title
 * @var string $content
 * @var list<array{type: string, message: string}> $flashes
 */
$personal = [
    ['/', 'Inicio', 'home'],
    ['/calendar', 'Calendario', 'calendar'],
    ['/absences', 'Mis ausencias', 'sun'],
    ['/time', 'Mi jornada', 'clock'],
    ['/time/week', 'Mi semana', 'calendar'],
    ['/allocations', 'Mis horas', 'briefcase'],
    ['/notifications', 'Notificaciones', 'bell'],
    ['/record', 'Mi registro', 'file'],
];
$administration = [
    ['/admin/requests', 'Solicitudes', 'inbox'],
    ['/admin/projects', 'Proyectos', 'briefcase'],
    ['/admin/services', 'Servicios', 'tag'],
    ['/admin/report/projects', 'Rentabilidad', 'euro'],
    ['/admin/capacity', 'Capacidad', 'gauge'],
    ['/admin/time', 'Fichajes', 'users'],
    ['/admin/incidents', 'Incidencias', 'alert'],
    ['/admin/people', 'Personas', 'users'],
    ['/admin/absence-types', 'Tipos de ausencia', 'tag'],
    ['/admin/holidays', 'Festivos', 'flag'],
    ['/admin/report/annual', 'Informe anual', 'chart'],
    ['/admin/settings', 'Configuración', 'sliders'],
];
$renderItems = function (array $items) {
    $paths = array_column($items, 0);
    $hasExact = in_array(true, array_map($this->isCurrentExact(...), $paths), true);
    foreach ($items as [$path, $label, $icon]) {
        $current = $hasExact ? $this->isCurrentExact($path) : $this->isCurrent($path);
        echo '<a class="nav-item' . ($current ? ' is-active' : '') . '" href="' . $this->e($path) . '"' . ($current ? ' aria-current="page"' : '') . '>'
            . '<span class="nav-item__icon">' . $this->icon($icon) . '</span><span>' . $this->e($label) . '</span>'
            . ($path === '/notifications' ? '<span class="nav-count" data-notif-count hidden></span>' : '')
            . '</a>';
    }
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#1c1c1c">
    <title><?= $this->e($title) ?> · La Cochera Horarios</title>
    <link rel="icon" href="<?= $this->asset('/assets/logo.svg') ?>" type="image/svg+xml">
    <link rel="stylesheet" href="<?= $this->asset('/assets/css/brand.css') ?>">
    <link rel="stylesheet" href="<?= $this->asset('/assets/css/app.css') ?>">
</head>
<body class="<?= $user === null ? 'guest' : 'app' ?>">
<a class="skip-link" href="#main">Saltar al contenido</a>
<?php if ($user !== null) : ?>
    <header class="topbar">
        <button class="topbar__toggle" id="nav-toggle" type="button" aria-controls="sidebar" aria-expanded="false" aria-label="Abrir menú"><?= $this->icon('menu') ?></button>
        <a href="/"><img src="<?= $this->asset('/assets/logo.svg') ?>" alt="La Cochera Studio" height="22"></a>
        <a class="topbar__bell" href="/notifications" aria-label="Notificaciones"><?= $this->icon('bell') ?><span class="nav-count" data-notif-count hidden></span></a>
    </header>
    <div class="backdrop" id="nav-backdrop" hidden></div>
    <aside class="sidebar" id="sidebar">
        <a class="sidebar__brand" href="/"><img src="<?= $this->asset('/assets/logo.svg') ?>" alt="La Cochera Studio" height="22"></a>
        <p class="sidebar__app">Horarios</p>
        <nav class="sidebar__nav" aria-label="Menú principal">
            <p class="nav-heading">Mi espacio</p>
            <?php $renderItems($personal); ?>
            <?php if ($user->isAdmin()) : ?>
                <p class="nav-heading">Administración</p>
                <?php $renderItems($administration); ?>
            <?php endif; ?>
        </nav>
        <div class="sidebar__footer">
            <div class="profile">
                <span class="profile__avatar" aria-hidden="true"><?= $this->e($this->initials($user->name)) ?></span>
                <span class="profile__text"><strong><?= $this->e($user->name) ?></strong><small><?= $this->e($this->label($user->role)) ?></small></span>
            </div>
            <a class="nav-item nav-item--small" href="/password/change"><span class="nav-item__icon"><?= $this->icon('key') ?></span><span>Cambiar contraseña</span></a>
            <a class="nav-item nav-item--small" href="/privacy"><span class="nav-item__icon"><?= $this->icon('shield') ?></span><span>Privacidad</span></a>
            <form method="post" action="/logout">
                <?= $this->csrfField() ?>
                <button class="nav-item nav-item--small nav-item--button" type="submit"><span class="nav-item__icon"><?= $this->icon('logout') ?></span><span>Salir</span></button>
            </form>
        </div>
    </aside>
    <main id="main" class="main">
<?php else : ?>
    <main id="main" class="guest__main">
        <a class="guest__logo" href="/"><img src="<?= $this->asset('/assets/logo.svg') ?>" alt="La Cochera Studio" height="28"></a>
<?php endif; ?>
    <?php foreach ($flashes as $flash) : ?>
        <div class="flash flash--<?= $this->e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
            <?= $this->e($flash['message']) ?>
        </div>
    <?php endforeach; ?>
    <?= $content ?>
    </main>
<?php if ($user !== null) : ?>
<script src="<?= $this->asset('/assets/js/nav.js') ?>"></script>
<?php endif; ?>
</body>
</html>
