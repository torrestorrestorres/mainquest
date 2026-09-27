<?php
/**
 * Sortable list for team / FAQ / partners: move up / down, show / hide, edit, delete.
 * @var array<int, array{id: int, title: string, subtitle?: string, image?: ?string, visible: bool}> $items
 * @var string $editUrl  e.g. /admin/team.php  (?id=… is added)
 * @var string $label    what one entry is called, e.g. "Person" (for the delete question)
 */
$count = count($items);
?>
<?php if (!$items): ?>
<p class="muted">Noch keine Einträge.</p>
<?php else: ?>
<ul class="event-list">
<?php foreach ($items as $index => $item): ?>
    <li class="event-row<?= $item['visible'] ? '' : ' event-row--hidden' ?>">
        <form class="sort-buttons" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
            <button class="btn btn--small btn--ghost" name="list_action" value="up" aria-label="Nach oben" <?= $index === 0 ? 'disabled' : '' ?>>↑</button>
            <button class="btn btn--small btn--ghost" name="list_action" value="down" aria-label="Nach unten" <?= $index === $count - 1 ? 'disabled' : '' ?>>↓</button>
        </form>
<?php if (array_key_exists('image', $item)): ?>
        <img class="event-row-image event-row-image--contain" src="<?= e($item['image'] ?: EVENT_DEFAULT_COVER) ?>" alt="" loading="lazy">
<?php endif; ?>
        <div class="event-row-info">
            <a class="event-row-title" href="<?= e($editUrl) ?>?id=<?= (int) $item['id'] ?>"><?= e($item['title']) ?></a>
<?php if (!empty($item['subtitle'])): ?>
            <span class="muted"><?= e($item['subtitle']) ?></span>
<?php endif; ?>
        </div>
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
            <button class="status status--<?= $item['visible'] ? 'published' : 'draft' ?> status-toggle" name="list_action" value="toggle"
                    title="Klicken zum <?= $item['visible'] ? 'Ausblenden' : 'Einblenden' ?>">
                <?= $item['visible'] ? 'Sichtbar' : 'Ausgeblendet' ?>
            </button>
        </form>
        <div class="event-row-actions">
            <a class="btn btn--small" href="<?= e($editUrl) ?>?id=<?= (int) $item['id'] ?>">Bearbeiten</a>
            <form method="post" data-confirm="<?= e($label) ?> „<?= e($item['title']) ?>“ wirklich löschen?">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
                <button class="btn btn--small btn--danger" name="list_action" value="delete">Löschen</button>
            </form>
        </div>
    </li>
<?php endforeach; ?>
</ul>
<?php endif; ?>
