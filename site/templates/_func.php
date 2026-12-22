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
 * Make Bootstrap's JavaScript modules available to import statements
 *
 * Outputs the import map, which tells the browser where names like "bootstrap/menu.js" and
 * "@floating-ui/dom" (imported by Bootstrap's own files) are located. It loads nothing itself:
 * assets/js/main.js decides which components are loaded.
 *
 * Call it once per page, above the first module script. Only for Bootstrap: other libraries
 * get their own script tag in the layout, or in the "head" region of the pages that need them.
 *
 * ~~~~~
 * <?= initBootstrap() ?>
 * ~~~~~
 *
 * @return string Script tag
 *
 */
function initBootstrap(): string {
	$url = wire()->config->urls->templates;
	$imports = [
		'bootstrap/' => 'lib/bootstrap/js/dist/',
		'@floating-ui/dom' => 'lib/floating-ui/dom.js', // menu, tooltip, popover, datepicker
		'@floating-ui/core' => 'lib/floating-ui/core.js', // used by @floating-ui/dom
		'vanilla-calendar-pro' => 'lib/vanilla-calendar-pro/index.js', // datepicker
	];
	$imports = array_map(fn(string $path) => $url . $path, $imports);
	$json = json_encode(['imports' => $imports], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR);
	return "<script type=\"importmap\">$json</script>";
}
