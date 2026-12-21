<?php namespace ProcessWire;

/**
 * Menu Manager: add/edit item form (content of the modal dialog)
 *
 * Posted with htmx to item/. Errors: this form comes back into the modal. Success: the
 * server retargets the response to the menu region and triggers mmClose.
 *
 * @var ProcessMenuManager $mm
 * @var Page $item New (no id) or existing menu item
 * @var Page $menu
 * @var array $values parent_id, title, link_type, link_page, link_url, new_tab
 * @var PageArray $linkTypes Records under /system/options/link-type/
 * @var array $parentOptions [id => indented label]: the menu, then its items
 * @var array $pageOptions [id => indented label]
 * @var array $errors Messages by field name ('form' for the whole form)
 * @var Sanitizer $sanitizer
 *
 */
$e = fn($s) => $sanitizer->entities((string) $s);
$isNew = !$item->id;
$typeKey = '';
foreach ($linkTypes as $type) if ((int) $type->id === (int) $values['link_type']) $typeKey = (string) $type->getUnformatted('key');
// field error: red border class and the message below the field
$err = fn(string $name) => isset($errors[$name]) ? ' uk-form-danger' : '';
$msg = fn(string $name) => isset($errors[$name]) ? "<p class='MenuManagerFieldError uk-text-danger uk-margin-remove'>" . $e($errors[$name]) . '</p>' : '';
?>
<button class="uk-modal-close-default" type="button" uk-close aria-label="<?= __('Close') ?>"></button>
<div class="uk-modal-header">
	<h2 class="uk-modal-title"><?= $isNew ? __('Add menu item') : __('Edit menu item') ?></h2>
</div>

<form class="uk-form-stacked MenuManagerItemForm" hx-post="<?= $mm->url('item') ?>" hx-target="#MenuManagerModalDialog" hx-swap="innerHTML">
	<div class="uk-modal-body">
		<div class="uk-margin">
			<label class="uk-form-label" for="mm_title"><?= __('Title') ?></label>
			<input class="uk-input<?= $err('title') ?>" id="mm_title" name="title" type="text" value="<?= $e($values['title']) ?>" required autofocus>
			<?= $msg('title') ?>
		</div>

		<div class="uk-margin">
			<label class="uk-form-label" for="mm_parent"><?= __('Parent') ?></label>
			<select class="uk-select<?= $err('parent_id') ?>" id="mm_parent" name="parent_id">
				<?php foreach ($parentOptions as $id => $label): ?>
					<option value="<?= $id ?>"<?= (int) $id === (int) $values['parent_id'] ? ' selected' : '' ?>><?= $e($label) ?></option>
				<?php endforeach ?>
			</select>
			<?= $msg('parent_id') ?>
		</div>

		<div class="uk-margin">
			<span class="uk-form-label"><?= __('Link type') ?></span>
			<div class="uk-form-controls uk-form-controls-text">
				<?php foreach ($linkTypes as $type): ?>
					<label class="uk-margin-right">
						<input class="uk-radio" type="radio" name="link_type" value="<?= $type->id ?>" data-key="<?= $e($type->getUnformatted('key')) ?>"<?= (int) $type->id === (int) $values['link_type'] ? ' checked' : '' ?>>
						<?= $e($type->getUnformatted('value')) ?>
					</label>
				<?php endforeach ?>
			</div>
			<?= $msg('link_type') ?>
		</div>

		<div class="uk-margin" data-link="<?= Website::linkPage ?>"<?= $typeKey === Website::linkExternal ? ' hidden' : '' ?>>
			<label class="uk-form-label" for="mm_link_page"><?= __('Page') ?></label>
			<select class="uk-select<?= $err('link_page') ?>" id="mm_link_page" name="link_page">
				<option value=""><?= __('Choose a page…') ?></option>
				<?php foreach ($pageOptions as $id => $label): ?>
					<option value="<?= $id ?>"<?= (int) $id === (int) $values['link_page'] ? ' selected' : '' ?>><?= $e($label) ?></option>
				<?php endforeach ?>
			</select>
			<?= $msg('link_page') ?>
		</div>

		<div class="uk-margin" data-link="<?= Website::linkExternal ?>"<?= $typeKey === Website::linkExternal ? '' : ' hidden' ?>>
			<label class="uk-form-label" for="mm_link_url"><?= __('URL') ?></label>
			<input class="uk-input<?= $err('link_url') ?>" id="mm_link_url" name="link_url" type="text" inputmode="url" value="<?= $e($values['link_url']) ?>" placeholder="https://">
			<?= $msg('link_url') ?>
		</div>

		<div class="uk-margin">
			<label><input class="uk-checkbox" type="checkbox" name="new_tab" value="1"<?= $values['new_tab'] ? ' checked' : '' ?>> <?= __('Open link in a new tab') ?></label>
		</div>

		<?php /* hidden inputs last: UIkit removes the top margin only from the first child */ ?>
		<?= $mm->csrfInput() ?>
		<input type="hidden" name="menu" value="<?= $menu->id ?>">
		<?php if (!$isNew): ?><input type="hidden" name="id" value="<?= $item->id ?>"><?php endif ?>
	</div>

	<div class="uk-modal-footer MenuManagerModalFooter">
		<?php if (!$isNew && $item->editable()): ?>
			<a class="uk-button uk-button-text" href="<?= $item->editUrl() ?>"><?= wireIconMarkup('external-link') ?> <?= __('Open in page editor') ?></a>
		<?php endif ?>
		<span class="uk-flex-1"></span>
		<button class="uk-button uk-button-default uk-modal-close" type="button"><?= __('Cancel') ?></button>
		<button class="uk-button uk-button-primary" type="submit"><?= $isNew ? __('Add item') : __('Save') ?></button>
	</div>
</form>
