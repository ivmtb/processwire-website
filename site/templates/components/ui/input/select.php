<?php

namespace ProcessWire;

/**
 * Component: select
 *
 * ~~~~~
 * <?= component('ui/input/select', [
 *   'name' => 'topic',
 *   'label' => 'Topic',
 *   'options' => ['sales' => 'Sales', 'support' => 'Support'],
 *   'placeholder' => 'Choose a topic',
 * ]) ?>
 *
 * // options from pages: id => title
 * 'options' => $items->explode('title', ['key' => 'id'])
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
 * - attrs (array): Extra attributes for the control
 * - options (array): value => label, required
 * - value (string|int|array): Selected value, or values with `multiple`
 * - placeholder (string): First option, with an empty value
 * - multiple (bool): Allow several values; '[]' is added to the name
 *
 */

/** @var Sanitizer $sanitizer */
/** @var array $props */

$options = $props['options'] ?? [];
if (($props['name'] ?? '') === '' || !$options) return;

$multiple = !empty($props['multiple']);
if ($multiple && !str_ends_with($props['name'], '[]')) $props['name'] .= '[]';

$attributes = array_merge([
	'class' => 'form-control' . (($props['error'] ?? '') !== '' ? ' is-invalid' : ''),
	'multiple' => $multiple,
], inputAttributes($props));

$selected = array_map('strval', (array) ($props['value'] ?? []));

$control = '<select' . htmlAttributes($attributes) . '>';
if (!$multiple && ($props['placeholder'] ?? '') !== '') {
	$control .= '<option value="">' . $sanitizer->entities1($props['placeholder']) . '</option>';
}
foreach ($options as $value => $label) {
	$control .= '<option' . htmlAttributes([
		'value' => (string) $value,
		'selected' => in_array((string) $value, $selected, true),
	]) . '>' . $sanitizer->entities1((string) $label) . '</option>';
}
$control .= '</select>';

echo component('ui/form/field', array_merge($props, [
	'id' => $attributes['id'],
	'control' => $control,
]));
