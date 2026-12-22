<?php

namespace ProcessWire;

/**
 * Component: radio
 *
 * Group of radio buttons, one per option. The label is the group's legend.
 *
 * ~~~~~
 * <?= component('ui/input/radio', [
 *   'name' => 'contact',
 *   'label' => 'How should we reply?',
 *   'options' => ['email' => 'Email', 'phone' => 'Phone'],
 *   'value' => 'email',
 * ]) ?>
 * ~~~~~
 *
 * Props:
 * - name (string): Required
 * - label (string)
 * - help (string): Text below the control
 * - error (string): Error message, also marks the control as invalid
 * - required (bool)
 * - disabled (bool)
 * - id (string): Default 'field-{name}'; set it when a name occurs twice on a page
 * - attrs (array): Extra attributes for every radio button
 * - options (array): value => label, required
 * - value (string|int): Selected value
 *
 */

/** @var Sanitizer $sanitizer */
/** @var array $props */

$options = $props['options'] ?? [];
if (($props['name'] ?? '') === '' || !$options) return;

$label = $sanitizer->entities1($props['label'] ?? '');
$help = $sanitizer->entities1($props['help'] ?? '');
$error = $sanitizer->entities1($props['error'] ?? '');
$selected = isset($props['value']) ? (string) $props['value'] : null;

// Help and error describe the group, so those attributes go on the fieldset
$attributes = inputAttributes($props);
$id = $attributes['id'];
$group = [
	'class' => 'form-group',
	'id' => $id,
	'role' => 'radiogroup',
	'aria-required' => !empty($props['required']) ? 'true' : null,
	'aria-invalid' => $attributes['aria-invalid'],
	'aria-describedby' => $attributes['aria-describedby'],
];
unset($attributes['aria-invalid'], $attributes['aria-describedby']);

$number = 0;

?>
<fieldset<?= htmlAttributes($group) ?>>
	<?php if ($label !== ''): ?>
		<legend class="form-label"><?= $label ?><?php if (!empty($props['required'])): ?> <span class="fg-danger" aria-hidden="true">*</span><?php endif; ?></legend>
	<?php endif; ?>
	<?php foreach ($options as $value => $optionLabel): ?>
		<?php
		$optionId = "$id-" . ++$number;
		$radio = array_merge($attributes, [
			'type' => 'radio',
			'class' => 'radio' . ($error !== '' ? ' is-invalid' : ''),
			'id' => $optionId,
			'value' => (string) $value,
			'checked' => (string) $value === $selected,
		]);
		?>
		<div class="form-field">
			<input<?= htmlAttributes($radio) ?>>
			<label for="<?= $sanitizer->entities($optionId) ?>"><?= $sanitizer->entities1((string) $optionLabel) ?></label>
		</div>
	<?php endforeach; ?>
	<?php if ($help !== ''): ?>
		<div class="form-text" id="<?= $sanitizer->entities($id) ?>-help"><?= $help ?></div>
	<?php endif; ?>
	<?php if ($error !== ''): ?>
		<div class="invalid-feedback d-block" id="<?= $sanitizer->entities($id) ?>-error"><?= $error ?></div>
	<?php endif; ?>
</fieldset>
