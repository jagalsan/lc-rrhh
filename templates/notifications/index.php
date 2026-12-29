<?php
/**
 * @var \LaCochera\Shared\Presentation\Http\View $this
 * @var list<\LaCochera\Notifications\Domain\Notification> $items
 * @var int $unread
 */
?>
<section class="card">
    <h1>Notificaciones</h1>
    <?php if ($unread > 0) : ?>
        <form method="post" action="/notifications/read">
            <?= $this->csrfField() ?>
            <button class="button button--ghost" type="submit">Marcar todas como leídas (<?= $unread ?>)</button>
        </form>
    <?php endif; ?>
    <?php if ($items === []) : ?>
        <p class="muted">No tienes notificaciones.</p>
    <?php else : ?>
        <ul class="notification-list">
        <?php foreach ($items as $item) : ?>
            <li class="notification<?= $item->isUnread() ? ' notification--unread' : '' ?>">
                <span class="notification__icon"><?= $this->icon($item->type === 'open_entry' ? 'alert' : 'clock') ?></span>
                <span class="notification__text">
                    <?= $this->e($item->body) ?>
                    <small><?= $this->e($item->createdAt->format('d/m/Y H:i')) ?></small>
                </span>
                <?php if ($item->url !== null) : ?>
                    <a class="button button--small" href="<?= $this->e($item->url) ?>">Ver</a>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
