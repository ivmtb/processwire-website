<?php

namespace ProcessWire;

/**
 * Component: text input
 *
 * Label and single-line input. The other text-like types (email, tel, date, ...) are
 * rendered by this component too.
 *
 * ~~~~~
 * <?= component('ui/input/text', ['name' => 'name', 'label' => 'Name', 'required' => true]) ?>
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
 * - value (string): Unencoded; ignored for passwords
 * - placeholder (string)
 * - autocomplete (string): e.g. 'name', 'email', 'tel'
 * - type (string): HTML input type (default 'text')
 *
 */

/** @var array $props */

if (($props['name'] ?? '') === '') return;

$type = $props['type'] ?? 'text';
$attributes = array_merge([
	'type' => $type,
	'class' => 'form-control' . (($props['error'] ?? '') !== '' ? ' is-invalid' : ''),
	'value' => $type === 'password' ? null : ($props['value'] ?? null),
	'placeholder' => $props['placeholder'] ?? null,
	'autocomplete' => $props['autocomplete'] ?? null,
], inputAttributes($props));

echo component('ui/form/field', array_merge($props, [
	'id' => $attributes['id'],
	'control' => '<input' . htmlAttributes($attributes) . '>',
]));
