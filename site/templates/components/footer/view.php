<?php

namespace ProcessWire;

/**
 * Component: footer
 *
 * Site name, menu from the Menu Manager and copyright. Top-level items with children
 * become columns (heading + links); items without children are listed together.
 *
 * ~~~~~
 * <?= component('footer') ?>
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

$links = [];   // top-level items without children
$columns = []; // top-level items with children
if ($menu->id) {
	foreach ($menu->children() as $item) {
		if (!$item instanceof MenuItemPage) continue;
		if ($item->numChildren(true)) {
			$columns[] = $item;
		} else if ($item->href() !== '') {
			$links[] = $item;
		}
	}
}

$a = static fn(MenuItemPage $item): string =>
	"<a class='fg-2 text-decoration-none' href='{$item->href()}'{$item->targetAttr()}>{$item->label()}</a>";

?>
<footer class="border-top mt-auto py-4">
	<div class="container">
		<div class="d-flex flex-wrap justify-content-between gap-2">

			<div>
				<a class="fw-semibold text-decoration-none" href="<?= $home->url ?>"><?= $siteName ?></a>
				<?php if ($links): ?>
					<ul class="list-unstyled mb-0 mt-3">
						<?php foreach ($links as $item): ?>
							<li class="mb-2"><?= $a($item) ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
			</div>

			<?php foreach ($columns as $column): ?>
				<div>
					<div class="fw-semibold"><?= $column->href() !== '' ? $a($column) : $column->label() ?></div>
					<ul class="list-unstyled mb-0 mt-3">
						<?php foreach ($column->children() as $item): ?>
							<?php if ($item instanceof MenuItemPage && $item->href() !== ''): ?>
								<li class="mb-2"><?= $a($item) ?></li>
							<?php endif; ?>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>

		</div>

		<p class="small fg-2 mb-0 mt-3">&copy; <?= date('Y') ?> <?= $siteName ?></p>
	</div>
</footer>
