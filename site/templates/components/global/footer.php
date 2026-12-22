<?php

namespace ProcessWire;

/**
 * Component: footer
 *
 * One row: site name, menu links inline, copyright. Wraps on small screens.
 * Only top-level menu items are shown; an item without a link of its own is replaced
 * by its sub items.
 *
 * ~~~~~
 * <?= component('global/footer') ?>
 * ~~~~~
 *
 * Props:
 * - menu (string): Menu name in the Menu Manager (default 'footer')
 *
 */

/** @var Pages $pages */
/** @var Website $website */
/** @var array $props */

$menu = $website->menu($props['menu'] ?? 'footer');
$home = $pages->get('/');
$siteName = $website->setting(Website::field_site_name) ?: 'Logo';

$links = [];
if ($menu->id) {
	foreach ($menu->children() as $item) {
		if (!$item instanceof MenuItemPage) continue;
		if ($item->href() !== '') {
			$links[] = $item;
			continue;
		}
		foreach ($item->children() as $child) {
			if ($child instanceof MenuItemPage && $child->href() !== '') $links[] = $child;
		}
	}
}

?>
<footer class="border-top mt-auto py-8">
	<div class="container d-flex flex-wrap align-items-center justify-content-between gap-5">

		<a class="fw-semibold text-decoration-none" href="<?= $home->url ?>">
			<?= $siteName ?>
		</a>

		<?php if ($links): ?>
			<nav aria-label="Footer">
				<ul class="list-unstyled d-flex flex-wrap gap-5 mb-0">
					<?php foreach ($links as $item): ?>
						<li><a class="fg-2 text-decoration-none" href="<?= $item->href() ?>" <?= $item->targetAttr() ?>><?= $item->label() ?></a></li>
					<?php endforeach; ?>
				</ul>
			</nav>
		<?php endif; ?>

		<p class="small fg-2 mb-0">&copy; <?= date('Y') ?> <?= $siteName ?></p>

	</div>
</footer>