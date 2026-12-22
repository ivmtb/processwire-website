<?php

namespace ProcessWire;

/**
 * Component: switch
 *
 * Checkbox that looks like an on/off switch. Nothing is submitted while it is off.
 *
 * ~~~~~
 * <?= component('ui/input/switch', ['name' => 'updates', 'label' => 'Email me updates', 'checked' => true]) ?>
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
	'role' => 'switch',
	'switch' => true, // native switch in Safari
	'value' => $props['value'] ?? '1',
	'checked' => !empty($props['checked']),
], inputAttributes($props));

echo component('ui/form/field', array_merge($props, [
	'id' => $attributes['id'],
	'control' => '<div class="switch"><input' . htmlAttributes($attributes) . '></div>',
	'labelAfter' => true,
]));
