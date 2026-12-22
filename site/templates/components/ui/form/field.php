<?php

namespace ProcessWire;

/**
 * Component: field
 *
 * Label, help text and error message around one form control. Used by the components in
 * ui/input/; call it directly only for a control that has no component of its own.
 *
 * ~~~~~
 * <?= component('ui/form/field', ['id' => 'city', 'label' => 'City', 'control' => $html]) ?>
 * ~~~~~
 *
 * Props:
 * - control (string): HTML of the control, output as is
 * - id (string): id of the control
 * - label (string)
 * - help (string): Text below the control
 * - error (string): Error message below the control
 * - required (bool): Adds an asterisk to the label
 * - labelAfter (bool): Label behind the control, for checkboxes and switches
 *
 */

/** @var Sanitizer $sanitizer */
/** @var array $props */

$control = $props['control'] ?? '';
if ($control === '') return;

$id = $sanitizer->entities($props['id'] ?? '');
$label = $sanitizer->entities1($props['label'] ?? '');
$help = $sanitizer->entities1($props['help'] ?? '');
$error = $sanitizer->entities1($props['error'] ?? '');
$labelAfter = !empty($props['labelAfter']);

if ($label !== '') {
	if (!empty($props['required'])) $label .= ' <span class="fg-danger" aria-hidden="true">*</span>';
	$label = '<label' . ($labelAfter ? '' : ' class="form-label"') . " for=\"$id\">$label</label>";
}

?>
<div class="form-field">
	<?= $labelAfter ? $control . $label : $label . $control ?>
	<?php if ($help !== ''): ?>
		<div class="form-text" id="<?= $id ?>-help"><?= $help ?></div>
	<?php endif; ?>
	<?php if ($error !== ''): ?>
		<div class="invalid-feedback d-block" id="<?= $id ?>-error"><?= $error ?></div>
	<?php endif; ?>
</div>
