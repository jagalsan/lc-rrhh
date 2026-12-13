<?php /** @var \LaCochera\Shared\Presentation\Http\View $this */ ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= $this->e($title) ?> · La Cochera Horarios</title>
    <link rel="stylesheet" href="/assets/css/brand.css">
    <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<a class="skip-link" href="#main">Saltar al contenido</a>
<header class="site-header">
    <a href="/"><img src="/assets/logo.svg" alt="La Cochera Studio"></a>
    <?php if ($user !== null) : ?>
        <nav class="site-nav" aria-label="Principal">
            <span><?= $this->e($user->name) ?></span>
            <form method="post" action="/logout">
                <?= $this->csrfField() ?>
                <button class="button button--link" type="submit">Salir</button>
            </form>
        </nav>
    <?php endif; ?>
</header>
<main id="main" class="container">
    <?php foreach ($flashes as $flash) : ?>
        <div class="flash flash--<?= $this->e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
            <?= $this->e($flash['message']) ?>
        </div>
    <?php endforeach; ?>
    <?= $content ?>
</main>
</body>
</html>
