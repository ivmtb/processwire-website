<?php

namespace ProcessWire;

/**
 * Render a component from /site/templates/components/{name}.php
 *
 * Each prop is available in the view as its own variable, and all props together
 * as `$props`. ProcessWire API variables ($page, $pages, $config, $sanitizer, ...)
 * are available too.
 *
 * ~~~~~
 * <?= component('global/navbar') ?>
 * <?= component('global/navbar.php') ?>
 * <?= component('card', ['title' => $item->title, 'url' => $item->url]) ?>
 * <?= component('cards/product', ['product' => $item]) ?>
 * ~~~~~
 *
 * In components/card.php:
 * ~~~~~
 * <a href="<?= $url ?>"><?= $title ?? 'Untitled' ?></a>
 * ~~~~~
 *
 * @param string $name Component name: file in /components/, with or without .php, may include subfolders (e.g. 'cards/product')
 * @param array $props Variables passed to the component view
 * @return string Rendered markup
 * @throws WireException When the component doesn't exist and $config->debug is on
 *
 */
function component(string $name, array $props = []): string {

	$config = wire()->config;
	$name = trim($name, '/');
	if (substr($name, -4) === '.php') $name = substr($name, 0, -4);

	// only allow simple names and subfolders, no path traversal
	if (!preg_match('{^[a-zA-Z0-9_-]+(/[a-zA-Z0-9_-]+)*$}', $name)) {
		throw new WireException("Invalid component name: '$name'");
	}

	$file = $config->paths->templates . "components/$name.php";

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

/**
 * Language code for <html lang> and hreflang, e.g. 'en', 'de' or 'pt-br'
 *
 * The code is the language's name, so name languages by their code. The main language is
 * always named 'default' in ProcessWire: its code is set here.
 *
 * ~~~~~
 * <html lang="<?= languageCode() ?>">
 * $code = languageCode($languages->get('de')); // 'de'
 * ~~~~~
 *
 * @param Language|null $language Default: the current user's language
 * @return string
 *
 */
function languageCode(?Language $language = null): string {
	$language = $language ?? wire()->user->language;
	if (!$language instanceof Language || !$language->id || $language->name === 'default') return 'en';
	return str_replace('_', '-', $language->name);
}

/**
 * Import map: the names that JavaScript modules can use in import statements
 *
 * Output it once per page, above the first module script. A name ending in a slash maps a
 * whole folder, and its path must end in a slash too.
 *
 * ~~~~~
 * <?= importMap(['bootstrap/' => 'lib/bootstrap/js/dist/']) ?>
 * // in a module script: import "bootstrap/menu.js";
 * ~~~~~
 *
 * @param array $imports Import names and their paths, relative to /site/templates/
 * @return string Script tag
 *
 */
function importMap(array $imports): string {
	$url = wire()->config->urls->templates;
	$imports = array_map(fn(string $path) => $url . $path, $imports);
	$json = json_encode(['imports' => (object) $imports], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR);
	return "<script type=\"importmap\">$json</script>";
}
