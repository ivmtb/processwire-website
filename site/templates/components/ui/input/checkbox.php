<?php

namespace ProcessWire;

/**
 * Component: checkbox
 *
 * Single checkbox with its label beside it. Nothing is submitted while it is off.
 *
 * ~~~~~
 * <?= component('ui/input/checkbox', ['name' => 'privacy', 'label' => 'I accept the privacy policy', 'required' => true]) ?>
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
 * - checked (bool)
 * - value (string): Submitted when checked (default '1')
 *
 */

/** @var array $props */

if (($props['name'] ?? '') === '') return;

$attributes = array_merge([
	'type' => 'checkbox',
	'class' => 'check' . (($props['error'] ?? '') !== '' ? ' is-invalid' : ''),
	'value' => $props['value'] ?? '1',
	'checked' => !empty($props['checked']),
], inputAttributes($props));

echo component('ui/form/field', array_merge($props, [
	'id' => $attributes['id'],
	'control' => '<input' . htmlAttributes($attributes) . '>',
	'labelAfter' => true,
]));
