<?php namespace ProcessWire;

/**
 * Menu Manager: main screen
 *
 * Tabs are links (?tab=<menu name>) in the admin theme's WireTabs style; only the active
 * menu is rendered. The one modal is filled by htmx with the item and menu forms.
 *
 * @var ProcessMenuManager $mm
 * @var PageArray $menus
 * @var Page|null $active The active menu
 * @var array $tabs WireTabs CSS classes: ul, ulAttrs, li (active), a (active)
 * @var string $vals hx-vals with the CSRF token, inherited by every request inside
 * @var Sanitizer $sanitizer
 *
 */
?>
<div id="MenuManager" hx-vals="<?= $vals ?>">
	<?php if (!$active): ?>
		<div class="uk-placeholder uk-text-center">
			<?= __('No menus yet. Developers create menus in the page tree: System → Menus, add a page with the “menu” template.') ?>
		</div>
	<?php else: ?>
		<ul class="<?= $tabs['ul'] ?> MenuManagerTabs" <?= $tabs['ulAttrs'] ?>>
			<?php foreach ($menus as $menu):
				$on = $menu->id === $active->id; ?>
				<li<?= $on && $tabs['li'] ? " class='{$tabs['li']}'" : '' ?>>
					<a href="<?= $mm->url('', ['tab' => $menu->name]) ?>"<?= $on ? " class='{$tabs['a']}' aria-current='page'" : '' ?>>
						<?= $sanitizer->entities($menu->title ?: $menu->name) ?>
						<?php if ($menu->isUnpublished()): ?><?= wireIconMarkup('eye-slash') ?><?php endif ?>
					</a>
				</li>
			<?php endforeach ?>
		</ul>
		<div class="MenuManagerPanel">
			<?= $mm->renderMenu($active) ?>
		</div>
	<?php endif ?>
</div>

<div id="MenuManagerModal" class="uk-flex-top" uk-modal="bg-close: false">
	<div id="MenuManagerModalDialog" class="uk-modal-dialog uk-margin-auto-vertical"></div>
</div>
