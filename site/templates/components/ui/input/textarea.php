<?php

namespace ProcessWire;

/**
 * Component: textarea
 *
 * ~~~~~
 * <?= component('ui/input/textarea', ['name' => 'message', 'label' => 'Message', 'rows' => 6]) ?>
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
 * - value (string): Unencoded
 * - placeholder (string)
 * - rows (int): Default 4
 *
 */

/** @var Sanitizer $sanitizer */
/** @var array $props */

if (($props['name'] ?? '') === '') return;

$attributes = array_merge([
	'class' => 'form-control' . (($props['error'] ?? '') !== '' ? ' is-invalid' : ''),
	'rows' => $props['rows'] ?? 4,
	'placeholder' => $props['placeholder'] ?? null,
], inputAttributes($props));

// The browser drops the first line break after <textarea>, so one is added to keep the value's own
$value = "\n" . $sanitizer->entities((string) ($props['value'] ?? ''));

echo component('ui/form/field', array_merge($props, [
	'id' => $attributes['id'],
	'control' => '<textarea' . htmlAttributes($attributes) . ">$value</textarea>",
]));
