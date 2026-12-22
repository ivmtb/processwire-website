<?php

namespace ProcessWire;

/**
 * Component: button
 *
 * A <button>, or a link that looks like one when `url` is given.
 *
 * ~~~~~
 * <?= component('ui/button', ['label' => 'Send', 'type' => 'submit']) ?>
 * <?= component('ui/button', ['label' => 'Learn more', 'url' => '/about/', 'variant' => 'outline']) ?>
 * ~~~~~
 *
 * Props:
 * - label (string): Button text, required
 * - url (string): Renders a link to this URL
 * - newTab (bool): Open the link in a new tab
 * - type (string): 'button' (default), 'submit' or 'reset'; not used for links
 * - variant (string): 'solid' (default), 'outline', 'subtle', 'text' or 'link'
 * - theme (string): Theme color: 'primary' (default), 'secondary', 'danger', ...
 * - size (string): 'xs', 'sm' or 'lg' (default: normal size)
 * - disabled (bool)
 * - class (string): Extra classes
 * - attrs (array): Extra attributes, e.g. ['data-bs-toggle' => 'dialog']
 *
 */

/** @var Sanitizer $sanitizer */
/** @var array $props */

$label = (string) ($props['label'] ?? '');
if ($label === '') return;

$url = (string) ($props['url'] ?? '');
$size = $props['size'] ?? '';
$disabled = !empty($props['disabled']);
$isLink = $url !== '';

$class = implode(' ', array_filter([
	'btn',
	'btn-' . ($props['variant'] ?? 'solid'),
	'theme-' . ($props['theme'] ?? 'primary'),
	$size ? "btn-$size" : '',
	$isLink && $disabled ? 'disabled' : '',
	$props['class'] ?? '',
]));

if ($isLink) {
	$tag = 'a';
	$newTab = !empty($props['newTab']);
	$attributes = [
		'class' => $class,
		'href' => $disabled ? null : $url,
		'role' => $disabled ? 'link' : null,
		'aria-disabled' => $disabled ? 'true' : null,
		'target' => $newTab ? '_blank' : null,
		'rel' => $newTab ? 'noopener' : null,
	];
} else {
	$tag = 'button';
	$attributes = [
		'class' => $class,
		'type' => $props['type'] ?? 'button',
		'disabled' => $disabled,
	];
}

$attributes = array_merge($attributes, $props['attrs'] ?? []);

?>
<<?= $tag . htmlAttributes($attributes) ?>><?= $sanitizer->entities1($label) ?></<?= $tag ?>>
