<?php namespace ProcessWire;

/**
 * Menu Manager: nested list of items (recursive through $mm->renderList())
 *
 * Every item contains a list for its sub items, empty or not, so items can be dropped in.
 * Items with sub items get a toggle and start collapsed; menu-manager.js opens the ones the
 * user expanded before (kept in the browser).
 *
 * @var ProcessMenuManager $mm
 * @var Page $parent Menu or menu item
 * @var PageArray $items Its menu items
 * @var int $depth
 * @var Sanitizer $sanitizer
 *
 */
$modal = 'hx-target="#MenuManagerModalDialog" hx-swap="innerHTML"';
$swap = 'hx-target="closest .MenuManagerMenu" hx-swap="outerHTML"';
?>
<ul class="MenuManagerList" id="MenuManagerList<?= $parent->id ?>" data-parent="<?= $parent->id ?>" data-depth="<?= $depth ?>">
	<?php foreach ($items as $item): /** @var MenuItemPage $item */
		$hidden = $item->isUnpublished();
		$title = $sanitizer->entities($item->getUnformatted('title') ?: __('(no title)'));
		$count = $item->numChildren(false);
		$external = $item->linkType() === Website::linkExternal;
		if ($external) {
			$url = (string) $item->getUnformatted('link_url');
			$target = $url !== '' ? $sanitizer->entities($url) : '';
		} else {
			$page = $item->getUnformatted('link_page');
			$target = $page instanceof Page && $page->id ? $sanitizer->entities($page->path) : '';
		}
		?>
		<li class="MenuManagerItem<?= $hidden ? ' is-hidden' : '' ?><?= $count ? ' is-collapsed' : '' ?>" data-id="<?= $item->id ?>">
			<div class="MenuManagerRow" data-drop="<?= __('Drop here') ?>">
				<span class="MenuManagerHandle" title="<?= __('Drag to move') ?>"><?= wireIconMarkup('bars', 'fw') ?></span>

				<?php if ($count): ?>
					<button type="button" class="MenuManagerToggle" aria-expanded="false" aria-controls="MenuManagerList<?= $item->id ?>" title="<?= __('Show or hide sub items') ?>"><?= wireIconMarkup('chevron-down', 'fw') ?></button>
				<?php else: ?>
					<span class="MenuManagerToggle MenuManagerToggleSpacer" aria-hidden="true"></span>
				<?php endif ?>

				<?php if ($item->editable()): ?>
					<button type="button" class="MenuManagerTitle" hx-get="<?= $mm->url('item', ['id' => $item->id]) ?>" <?= $modal ?>><?= $title ?></button>
				<?php else: ?>
					<span class="MenuManagerTitle"><?= $title ?></span>
				<?php endif ?>

				<?php if ($count): ?>
					<span class="uk-badge MenuManagerCount" title="<?= __('Sub items') ?>"><?= $count ?></span>
				<?php endif ?>

				<span class="MenuManagerTarget">
					<?php if ($target !== ''): ?>
						<?= wireIconMarkup($external ? 'external-link' : 'file-text-o', 'fw') ?> <?= $target ?>
					<?php else: ?>
						<span class="uk-text-danger"><?= wireIconMarkup('exclamation-triangle', 'fw') ?> <?= $external ? __('no URL') : __('no page') ?></span>
					<?php endif ?>
					<?php if ($item->get('new_tab')): ?>
						<span class="uk-text-muted" title="<?= __('Opens in a new tab') ?>"><?= wireIconMarkup('clone', 'fw') ?></span>
					<?php endif ?>
				</span>

				<span class="uk-label <?= $external ? 'MenuManagerLabelExternal' : 'MenuManagerLabelPage' ?>"><?= $external ? __('External') : __('Page') ?></span>
				<?php if ($hidden): ?>
					<span class="uk-label uk-label-warning"><?= __('Hidden') ?></span>
				<?php endif ?>

				<span class="MenuManagerActions">
					<?php if ($item->addable(Website::template_menu_item)): ?>
						<button type="button" class="uk-icon-button" title="<?= __('Add sub item') ?>" hx-get="<?= $mm->url('item', ['parent' => $item->id]) ?>" <?= $modal ?>><?= wireIconMarkup('plus') ?></button>
					<?php endif ?>
					<?php if ($item->publishable()): ?>
						<button type="button" class="uk-icon-button" title="<?= $hidden ? __('Show') : __('Hide') ?>" hx-post="<?= $mm->url('save') ?>" hx-vals="<?= $mm->hxVals(['action' => 'toggle', 'id' => $item->id]) ?>" <?= $swap ?>><?= wireIconMarkup($hidden ? 'eye' : 'eye-slash') ?></button>
					<?php endif ?>
					<?php if ($item->trashable()): ?>
						<button type="button" class="uk-icon-button MenuManagerDanger" title="<?= __('Delete') ?>"
							hx-post="<?= $mm->url('save') ?>" hx-vals="<?= $mm->hxVals(['action' => 'trash', 'id' => $item->id]) ?>" <?= $swap ?>
							hx-confirm="<?= $sanitizer->entities(sprintf($count ? __('Delete “%s” and its sub items?') : __('Delete “%s”?'), $item->getUnformatted('title'))) ?>"><?= wireIconMarkup('trash-o') ?></button>
					<?php endif ?>
				</span>
			</div>
			<?= $mm->renderList($item, $depth + 1) ?>
		</li>
	<?php endforeach ?>
</ul>
