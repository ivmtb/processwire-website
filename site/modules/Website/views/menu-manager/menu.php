<?php namespace ProcessWire;

/**
 * Menu Manager: one menu (the region htmx swaps after every change)
 *
 * @var ProcessMenuManager $mm
 * @var Page $menu
 * @var Sanitizer $sanitizer
 *
 */
$modal = 'hx-target="#MenuManagerModalDialog" hx-swap="innerHTML"';
$hasItems = $menu->numChildren(false) > 0;
$hasNested = $hasItems && $menu->find('template=' . Website::template_menu_item . ', num_children>0, include=unpublished, limit=1')->count() > 0;
?>
<div class="MenuManagerMenu" id="MenuManagerMenu<?= $menu->id ?>" data-menu="<?= $menu->id ?>" data-save-url="<?= $mm->url('save') ?>" hx-vals="<?= $mm->hxVals(['menu' => $menu->id]) ?>">

	<div class="MenuManagerToolbar">
		<?php if ($menu->addable(Website::template_menu_item)): ?>
			<button type="button" class="uk-button uk-button-primary uk-button-small" hx-get="<?= $mm->url('item', ['parent' => $menu->id]) ?>" <?= $modal ?>>
				<?= wireIconMarkup('plus') ?> <?= __('Add item') ?>
			</button>
		<?php endif ?>
		<?php if ($hasNested): ?>
			<span class="MenuManagerToolbarGroup">
				<button type="button" class="uk-button uk-button-default uk-button-small" data-mm="expand-all"><?= wireIconMarkup('expand') ?> <?= __('Expand all') ?></button>
				<button type="button" class="uk-button uk-button-default uk-button-small" data-mm="collapse-all"><?= wireIconMarkup('compress') ?> <?= __('Collapse all') ?></button>
			</span>
		<?php endif ?>
		<?php if ($mm->hasCache()): ?>
			<button type="button" class="uk-button uk-button-default uk-button-small" title="<?= __('Menus are on every page, so this clears all saved pages') ?>" hx-post="<?= $mm->url('clear-cache') ?>" hx-swap="none">
				<?= wireIconMarkup('bolt') ?> <?= __('Clear cache') ?>
			</button>
		<?php endif ?>
	</div>

	<?php if (!$hasItems): ?>
		<div class="uk-placeholder uk-text-center MenuManagerEmpty"><?= __('This menu has no items yet. Add the first one.') ?></div>
	<?php endif ?>

	<div class="MenuManagerTree">
		<?= $mm->renderList($menu) ?>
	</div>

	<?php if ($hasItems): ?>
		<p class="MenuManagerHelp uk-text-meta">
			<?= wireIconMarkup('info-circle') ?>
			<?= __('Drag items by the handle to sort them. Drop an item onto the area below another item to make it a sub item (dropdown). Click a title to edit it.') ?>
		</p>
	<?php endif ?>
</div>
