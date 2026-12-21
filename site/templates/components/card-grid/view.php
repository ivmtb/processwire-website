<?php

namespace ProcessWire;

/**
 * Component: card-grid
 *
 * Section with a responsive grid of page cards (1 / 2 / 3 columns). Renders nothing
 * when there are no items.
 *
 * ~~~~~
 * <?= component('card-grid', ['title' => 'In this section', 'items' => $page->children()]) ?>
 * ~~~~~
 *
 * Props:
 * - items (PageArray): Pages to show as cards
 * - title (string): Section heading, optional (plain text, gets entity-encoded)
 *
 */

/** @var Sanitizer $sanitizer */
/** @var array $props */

$items = $props['items'] ?? null;
if (!$items instanceof PageArray || !$items->count()) return;
$title = $props['title'] ?? '';

?>
<section class="py-5">
	<div class="container">
		<?php if ($title): ?>
			<h2 class="mb-4"><?= $sanitizer->entities($title) ?></h2>
		<?php endif; ?>
		<div class="row row-cols-1 md:row-cols-2 lg:row-cols-3 g-4">
			<?php foreach ($items as $item): ?>
				<div class="col">
					<?= component('card', ['item' => $item, 'heading' => $title ? 'h3' : 'h2']) ?>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>
