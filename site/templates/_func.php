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

/**
 * Render an array as HTML attributes, with a leading space
 *
 * True renders the attribute without a value, null and false leave it out. Values are
 * entity-encoded here, so pass them unencoded.
 *
 * ~~~~~
 * <input<?= htmlAttributes(['type' => 'text', 'name' => 'city', 'required' => true]) ?>>
 * // <input type="text" name="city" required>
 * ~~~~~
 *
 * @param array $attributes
 * @return string
 * @throws WireException When an attribute name is invalid
 *
 */
function htmlAttributes(array $attributes): string {
	$out = '';
	foreach ($attributes as $name => $value) {
		if ($value === null || $value === false) continue;
		if (!preg_match('{^[^\s"\'<>/=]+$}', (string) $name)) {
			throw new WireException("Invalid attribute name: '$name'");
		}
		$out .= $value === true ? " $name" : " $name=\"" . wire()->sanitizer->entities((string) $value) . '"';
	}
	return $out;
}

/**
 * Attributes shared by all form controls in components/ui/input/, from the component's props
 *
 * Reads name, id, required, disabled, help, error and attrs. The ids in aria-describedby
 * are those of the help and error text that components/ui/form/field.php renders.
 *
 * @param array $props
 * @return array Attributes for htmlAttributes()
 *
 */
function inputAttributes(array $props): array {
	$name = (string) ($props['name'] ?? '');
	$id = (string) ($props['id'] ?? '');
	if ($id === '') $id = 'field-' . trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', $name), '-');

	$describedBy = [];
	if (($props['help'] ?? '') !== '') $describedBy[] = "$id-help";
	if (($props['error'] ?? '') !== '') $describedBy[] = "$id-error";

	return array_merge([
		'id' => $id,
		'name' => $name,
		'required' => !empty($props['required']),
		'disabled' => !empty($props['disabled']),
		'aria-invalid' => ($props['error'] ?? '') !== '' ? 'true' : null,
		'aria-describedby' => $describedBy ? implode(' ', $describedBy) : null,
	], $props['attrs'] ?? []);
}

/**
 * Current captcha question for a field, e.g. '3 + 5'
 *
 * The answer is kept in the session, never in the markup. The question stays the same until
 * captchaIsValid() checks it, so a form that is open in two tabs shows the same one.
 *
 * @param string $name Field name
 * @return string
 *
 */
function captchaQuestion(string $name = 'captcha'): string {
	$session = wire()->session;
	$numbers = $session->getFor('captcha', $name);
	if (!is_array($numbers)) {
		$numbers = [random_int(1, 9), random_int(1, 9)];
		$session->setFor('captcha', $name, $numbers);
	}
	return implode(' + ', $numbers);
}

/**
 * Check the posted answer to the captcha rendered by components/ui/input/captcha.php
 *
 * Each question can be checked once, right or wrong: the next render shows a new one. So
 * call this once per request.
 *
 * ~~~~~
 * // in an action
 * if (!captchaIsValid()) $errors['captcha'] = 'Please solve the sum again.';
 * ~~~~~
 *
 * @param string $name Field name
 * @return bool
 *
 */
function captchaIsValid(string $name = 'captcha'): bool {
	$session = wire()->session;
	$numbers = $session->getFor('captcha', $name);
	$session->removeFor('captcha', $name);
	$answer = wire()->input->post($name);
	return is_array($numbers) && is_string($answer) && trim($answer) === (string) array_sum($numbers);
}
