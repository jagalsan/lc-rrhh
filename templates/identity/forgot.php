<?php /** @var \LaCochera\Shared\Presentation\Http\View $this */ ?>
<section class="card card--narrow">
    <h1>He olvidado mi contraseña</h1>
    <p>Escribe tu usuario o tu email. Si existe una cuenta, te enviaremos un enlace para elegir una contraseña nueva.</p>
    <form method="post" action="/forgot">
        <?= $this->csrfField() ?>
        <div class="field"><label for="login">Usuario o email</label>
            <input id="login" name="login" type="text" autocomplete="username" autocapitalize="none" required autofocus></div>
        <button class="button button--block" type="submit">Enviar enlace</button>
    </form>
    <p><a href="/login">Volver a entrar</a></p>
</section>
