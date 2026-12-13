<?php /** @var \LaCochera\Shared\Presentation\Http\View $this */ ?>
<section class="card card--narrow">
    <h1>Cambiar contraseña</h1>
    <?php if ($forced) : ?>
        <p>Por seguridad, tienes que elegir una contraseña nueva antes de seguir.</p>
    <?php endif; ?>
    <form method="post" action="/password/change">
        <?= $this->csrfField() ?>
        <div class="field">
            <label for="current_password">Contraseña actual</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
        </div>
        <div class="field">
            <label for="new_password">Contraseña nueva</label>
            <input id="new_password" name="new_password" type="password" autocomplete="new-password" minlength="<?= (int) $minLength ?>" required aria-describedby="new_password_help">
            <small id="new_password_help">Mínimo <?= (int) $minLength ?> caracteres.</small>
        </div>
        <div class="field">
            <label for="confirmation">Repite la contraseña nueva</label>
            <input id="confirmation" name="confirmation" type="password" autocomplete="new-password" minlength="<?= (int) $minLength ?>" required>
        </div>
        <button class="button button--block" type="submit">Guardar contraseña</button>
    </form>
</section>
