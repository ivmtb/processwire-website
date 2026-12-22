<?php

namespace ProcessWire;

/**
 * Component: hidden input
 *
 * ~~~~~
 * <?= component('ui/input/hidden', ['name' => 'return', 'value' => $page->url]) ?>
 * ~~~~~
 *
 * Props:
 * - name (string): Required
 * - value (string): Unencoded
 * - id (string): Default none
 * - attrs (array): Extra attributes
 *
 */

/** @var array $props */

if (($props['name'] ?? '') === '') return;

$attributes = array_merge([
	'type' => 'hidden',
	'name' => $props['name'],
	'value' => $props['value'] ?? '',
	'id' => $props['id'] ?? null,
], $props['attrs'] ?? []);

?>
<input<?= htmlAttributes($attributes) ?>>
