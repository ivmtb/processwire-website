<?php

namespace ProcessWire;

/**
 * Component: card
 *
 * A page as a card: image, title and summary. The whole card is clickable.
 *
 * ~~~~~
 * <?= component('card', ['item' => $child]) ?>
 * ~~~~~
 *
 * Props:
 * - item (Page): Page to show
 * - heading (string): Heading tag (default 'h3'), e.g. 'h2' when the cards have no section title
 *
 */

/** @var array $props */

$item = $props['item'] ?? null;
if (!$item instanceof Page || !$item->id) return;

$heading = in_array($props['heading'] ?? 'h3', ['h2', 'h3', 'h4'], true) ? ($props['heading'] ?? 'h3') : 'h3';
$image = pageImage($item);

?>
<article class="card h-100 position-relative">
	<?php if ($image): ?>
		<img class="card-img-top ratio-16x9 object-fit-cover" src="<?= $image->size(800, 450)->url ?>" alt="" width="800" height="450" loading="lazy">
	<?php endif; ?>
	<div class="card-body">
		<<?= $heading ?> class="h5 mb-2">
			<a class="stretched-link text-decoration-none" href="<?= $item->url ?>"><?= $item->title ?></a>
		</<?= $heading ?>>
		<?php if ($item->get('summary')): ?>
			<p class="fg-2 mb-0"><?= $item->get('summary') ?></p>
		<?php endif; ?>
	</div>
</article>
