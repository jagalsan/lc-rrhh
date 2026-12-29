<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var string $action
 * @var string $token
 * @var int $minLength
 * @var string $heading
 */
?>
<section class="card card--narrow">
    <h1><?= $this->e($heading) ?></h1>
    <form method="post" action="<?= $this->e($action) ?>">
        <?= $this->csrfField() ?>
        <input type="hidden" name="token" value="<?= $this->e($token) ?>">
        <div class="field"><label for="new_password">Contraseña nueva</label>
            <input id="new_password" name="new_password" type="password" autocomplete="new-password" minlength="<?= (int) $minLength ?>" required aria-describedby="help">
            <small id="help">Mínimo <?= (int) $minLength ?> caracteres.</small></div>
        <div class="field"><label for="confirmation">Repite la contraseña</label>
            <input id="confirmation" name="confirmation" type="password" autocomplete="new-password" minlength="<?= (int) $minLength ?>" required></div>
        <button class="button button--block" type="submit">Guardar contraseña</button>
    </form>
</section>
