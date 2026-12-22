<?php

namespace ProcessWire;

/**
 * Component: file input
 *
 * The form needs enctype="multipart/form-data"; ui/form/form adds it for fields of this type.
 *
 * ~~~~~
 * <?= component('ui/input/file', ['name' => 'cv', 'label' => 'CV', 'accept' => '.pdf']) ?>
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
 * - accept (string): Allowed types, e.g. '.pdf,image/*' (the action has to check them too)
 * - multiple (bool): Allow several files; '[]' is added to the name
 *
 */

/** @var array $props */

if (($props['name'] ?? '') === '') return;

$multiple = !empty($props['multiple']);
if ($multiple && !str_ends_with($props['name'], '[]')) $props['name'] .= '[]';

unset($props['value']);
$props['attrs'] = array_merge([
	'accept' => $props['accept'] ?? null,
	'multiple' => $multiple,
], $props['attrs'] ?? []);

echo component('ui/input/text', ['type' => 'file'] + $props);
