<?php

namespace ProcessWire;

/**
 * Render a component from /site/templates/components/{name}/view.php
 *
 * Each prop is available in the view as its own variable, and all props together
 * as `$props`. ProcessWire API variables ($page, $pages, $config, $sanitizer, ...)
 * are available too.
 *
 * ~~~~~
 * <?= component('navbar') ?>
 * <?= component('card', ['title' => $item->title, 'url' => $item->url]) ?>
 * <?= component('cards/product', ['product' => $item]) ?>
 * ~~~~~
 *
 * In components/card/view.php:
 * ~~~~~
 * <a href="<?= $url ?>"><?= $title ?? 'Untitled' ?></a>
 * ~~~~~
 *
 * @param string $name Component name: folder in /components/, may include subfolders (e.g. 'cards/product')
 * @param array $props Variables passed to the component view
 * @return string Rendered markup
 * @throws WireException When the component doesn't exist and $config->debug is on
 *
 */
function component(string $name, array $props = []): string {

	$config = wire()->config;
	$name = trim($name, '/');

	// only allow simple names and subfolders, no path traversal
	if (!preg_match('{^[a-zA-Z0-9_-]+(/[a-zA-Z0-9_-]+)*$}', $name)) {
		throw new WireException("Invalid component name: '$name'");
	}

	$file = $config->paths->templates . "components/$name/view.php";

	if (!is_file($file)) {
		$error = "Component not found: '$name' ($file)";
		if ($config->debug) throw new WireException($error);
		wire()->log->error($error);
		return '';
	}

	if (array_key_exists('props', $props)) {
		throw new WireException("Component '$name': 'props' is a reserved prop name");
	}

	return wire()->files->render($file, array_merge($props, ['props' => $props]));
}

/**
 * First image of a page's image field, whether it holds one image or many
 *
 * ~~~~~
 * $image = pageImage($page);          // field "image"
 * $image = pageImage($page, 'photos'); // another image field
 * ~~~~~
 *
 * @param Page $page
 * @param string $field Image field name
 * @return Pageimage|null
 *
 */
function pageImage(Page $page, string $field = 'image'): ?Pageimage {
	if (!$page->template->hasField($field)) return null;
	$value = $page->get($field);
	if ($value instanceof Pageimages) $value = $value->first();
	return $value instanceof Pageimage ? $value : null;
}
