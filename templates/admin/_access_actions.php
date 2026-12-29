<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var \LaCochera\Identity\Domain\User|null $person
 */
if ($person === null) {
    return;
}
?>
<hr>
<h2>Acceso</h2>
<p><?= $person->passwordHash === null ? 'Esta persona aún no ha elegido contraseña.' : 'Esta persona ya tiene contraseña.' ?></p>
<form method="post" action="/admin/people/first-access" class="inline-form">
    <?= $this->csrfField() ?>
    <input type="hidden" name="id" value="<?= (int) $person->id ?>">
    <button class="button button--outline" type="submit">Enviar enlace de primer acceso</button>
</form>
<form method="post" action="/admin/people/reset-password" class="inline-form">
    <?= $this->csrfField() ?>
    <input type="hidden" name="id" value="<?= (int) $person->id ?>">
    <button class="button button--outline" type="submit">Restablecer contraseña</button>
</form>
<p class="muted">El enlace de primer acceso caduca a los 7 días y funciona una vez. Al reenviarlo, el anterior deja de valer.</p>
