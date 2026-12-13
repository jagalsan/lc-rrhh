<?php /** @var \LaCochera\Shared\Presentation\Http\View $this */ ?>
<section class="card card--narrow">
    <h1>Entrar</h1>
    <form method="post" action="/login">
        <?= $this->csrfField() ?>
        <div class="field">
            <label for="username">Usuario</label>
            <input id="username" name="username" type="text" value="<?= $this->e($username) ?>" placeholder="lc.nombre" autocomplete="username" autocapitalize="none" required autofocus>
        </div>
        <div class="field">
            <label for="password">Contraseña</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <button class="button button--block" type="submit">Entrar</button>
    </form>
    <p><a href="/forgot">He olvidado mi contraseña</a></p>
</section>
