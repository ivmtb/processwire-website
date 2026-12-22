<?php

namespace ProcessWire;

/**
 * Component: navbar
 *
 * Logo, menu from the Menu Manager, and an optional CTA button. Below the lg breakpoint
 * the menu and CTA move into a drawer opened by the toggler. Nested menu items become
 * dropdowns (and submenus inside them).
 *
 * ~~~~~
 * <?= component('global/navbar', [
 *   'cta' => ['label' => 'Contact', 'url' => $pages->get('/contact/')->url],
 * ]) ?>
 * ~~~~~
 *
 * Props:
 * - menu (string): Menu name in the Menu Manager (default 'main')
 * - cta (array|null): ['label' => string, 'url' => string, 'newTab' => bool], or null for no button
 * - id (string): id prefix for the drawer (default 'navbar'), change it when using two navbars
 *
 */

/** @var Page $page */
/** @var Pages $pages */
/** @var Sanitizer $sanitizer */
/** @var Website $website */
/** @var array $props */

$menu = $website->menu($props['menu'] ?? 'main');
$cta = $props['cta'] ?? null;
$id = $sanitizer->htmlClass($props['id'] ?? 'navbar');

$home = $pages->get('/');
$siteName = $website->setting(Website::field_site_name) ?: 'Logo';
$logo = $website->setting(Website::field_logo);

// Visible items: published, not hidden, with a link or with visible children
$visible = static function (Page $parent): array {
	$items = [];
	foreach ($parent->children() as $item) {
		if (!$item instanceof MenuItemPage) continue;
		if ($item->href() === '' && !$item->numChildren(true)) continue;
		$items[] = $item;
	}
	return $items;
};

// A link item (top level: nav-link, in a dropdown: menu-item)
$link = static function (MenuItemPage $item, string $class) use ($page): string {
	$active = $item->isActive($page);
	$current = $item->linkType() === Website::linkPage && $item->getUnformatted('link_page')?->id === $page->id;
	$class .= $active ? ' active' : '';
	$aria = $current ? " aria-current='page'" : '';
	return "<a class='$class' href='{$item->href()}'{$item->targetAttr()}$aria>{$item->label()}</a>";
};

// Dropdown content: the parent's own link first (its label opens the dropdown), then children
$dropdown = static function (MenuItemPage $parent) use (&$dropdown, $visible, $link): string {
	$out = "<div class='menu'>";
	if ($parent->href() !== '') {
		$out .= $link($parent, 'menu-item') . "<hr class='menu-divider'>";
	}
	foreach ($visible($parent) as $item) {
		if ($visible($item)) {
			$out .= "<div class='submenu'>" .
				"<button class='menu-item' type='button'>{$item->label()}</button>" .
				$dropdown($item) .
				"</div>";
		} else {
			$out .= $link($item, 'menu-item');
		}
	}
	return $out . "</div>";
};

?>
<nav class="navbar lg:navbar-expand" aria-label="Main">
	<div class="container">

		<a class="navbar-brand d-flex align-items-center gap-2" href="<?= $home->url ?>">
			<?php if ($logo instanceof Pageimage): ?>
				<img src="<?= $logo->url ?>" alt="<?= $siteName ?>" height="32">
			<?php else: ?>
				<?= $siteName ?>
			<?php endif; ?>
		</a>

		<button class="btn navbar-toggler" type="button" data-bs-toggle="drawer" data-bs-target="#<?= $id ?>-drawer" aria-controls="<?= $id ?>-drawer" aria-label="Open menu">
			<span class="navbar-toggler-icon"></span>
		</button>

		<dialog class="lg:drawer drawer-end" id="<?= $id ?>-drawer" aria-labelledby="<?= $id ?>-drawer-title">
			<div class="drawer-header">
				<h2 class="drawer-title" id="<?= $id ?>-drawer-title"><?= $siteName ?></h2>
				<button class="btn-close" type="button" data-bs-dismiss="drawer" aria-label="Close menu"></button>
			</div>

			<div class="drawer-body flex-column lg:flex-row lg:align-items-center">
				<?php if ($menu->id): ?>
					<ul class="nav navbar-nav flex-column lg:flex-row lg:ms-auto">
						<?php foreach ($visible($menu) as $item): ?>
							<li class="nav-item">
								<?php if ($visible($item)): ?>
									<button class="nav-link<?= $item->isActive($page) ? ' active' : '' ?>" type="button" data-bs-toggle="menu" aria-expanded="false">
										<?= $item->label() ?>
										<svg class="nav-chevron" viewBox="0 0 16 16" width="12" height="12" aria-hidden="true"><path d="m4 6 4 4 4-4" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"/></svg>
									</button>
									<?= $dropdown($item) ?>
								<?php else: ?>
									<?= $link($item, 'nav-link') ?>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>

				<?php if (!empty($cta['label']) && !empty($cta['url'])): ?>
					<a class="btn btn-solid theme-primary mt-3 lg:mt-0 lg:ms-3" href="<?= $sanitizer->entities($cta['url']) ?>"<?= !empty($cta['newTab']) ? " target='_blank' rel='noopener'" : '' ?>>
						<?= $sanitizer->entities($cta['label']) ?>
					</a>
				<?php endif; ?>
			</div>
		</dialog>

	</div>
</nav>
