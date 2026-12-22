<?php

namespace ProcessWire;

/**
 * Component: form
 *
 * Form built from an array of fields, with a submit button. Each field is rendered by
 * ui/input/{type}.php and takes the props of that component.
 *
 * ~~~~~
 * <?= component('ui/form/form', [
 *   'id' => 'contact',
 *   'action' => '/actions/contact-form/',
 *   'honeypot' => true,
 *   'return' => $page->url,
 *   'submit' => 'Send',
 *   'fields' => [
 *     ['name' => 'name', 'label' => 'Name', 'required' => true, 'col' => 'md:col-6'],
 *     ['type' => 'email', 'name' => 'email', 'label' => 'Email', 'required' => true, 'col' => 'md:col-6'],
 *     ['type' => 'textarea', 'name' => 'message', 'label' => 'Message', 'required' => true],
 *     ['type' => 'captcha', 'name' => 'captcha'],
 *   ],
 * ]) ?>
 * ~~~~~
 *
 * Props:
 * - fields (array): Required. Per field the props of its ui/input component, plus:
 *   - type (string): Component name in ui/input/ (default 'text')
 *   - col (string): Grid classes for the field's width, e.g. 'md:col-6' (default: full width)
 * - id (string): id of the form and prefix of the field ids (default 'form'); must be unique on the page
 * - action (string): URL (default: the current URL)
 * - ajax (string): URL of an action that returns JSON. Submito validates the form and sends it
 *   there (assets/js/forms.js); `action` stays the fallback without JavaScript
 * - method (string): 'post' (default) or 'get'
 * - submit (string|array|false): Button label, props for ui/button, or false for no button (default 'Submit')
 * - values (array): name => value, to fill in the form again; wins over a field's own value.
 *   For a checkbox or switch the value says whether it is on
 * - errors (array): name => message, as returned by an action
 * - csrf (string|false): CSRF token name. Default for a post to /actions/{name}/: that name,
 *   which is what the action checks. Otherwise no token
 * - honeypot (bool): Add the hidden "website" field that actions check for spam (default false)
 * - return (string): Local URL the action redirects to after a normal post
 * - class (string): Extra classes
 * - attrs (array): Extra attributes, e.g. ['autocomplete' => 'off']
 *
 */

/** @var Config $config */
/** @var Session $session */
/** @var array $props */

$fields = $props['fields'] ?? [];
if (!$fields) return;

$id = $props['id'] ?? 'form';
$action = (string) ($props['action'] ?? '');
$isPost = strtolower($props['method'] ?? 'post') !== 'get';
$values = $props['values'] ?? [];
$errors = $props['errors'] ?? [];

$submit = $props['submit'] ?? 'Submit';
if (is_string($submit)) $submit = ['label' => $submit];

$csrf = $props['csrf'] ?? null;
if ($csrf === null) {
	$actionsUrl = preg_quote($config->urls->root . 'actions/', '{}');
	$csrf = preg_match('{^' . $actionsUrl . '([a-z0-9-]+)/?$}', $action, $matches) ? $matches[1] : false;
}

$hidden = '';
$columns = [];
$hasFile = false;

foreach ($fields as $field) {
	$name = (string) ($field['name'] ?? '');
	if ($name === '') continue;

	$type = $field['type'] ?? 'text';
	$key = str_ends_with($name, '[]') ? substr($name, 0, -2) : $name;
	$col = $field['col'] ?? '';
	unset($field['col']);

	if (array_key_exists($key, $values)) {
		$prop = in_array($type, ['checkbox', 'switch'], true) ? 'checked' : 'value';
		$field[$prop] = $values[$key];
	}

	if ($type === 'hidden') {
		$hidden .= component('ui/input/hidden', $field);
		continue;
	}

	if ($type === 'file') $hasFile = true;
	if (isset($errors[$key])) $field['error'] = $errors[$key];
	$field['id'] = $field['id'] ?? "$id-" . trim(preg_replace('/[^a-zA-Z0-9_-]+/', '-', $name), '-');

	$columns[] = ['class' => trim("col-12 $col"), 'html' => component("ui/input/$type", $field)];
}

$attributes = array_merge([
	'id' => $id,
	'class' => $props['class'] ?? null,
	'method' => $isPost ? 'post' : 'get',
	'action' => $action !== '' ? $action : null,
	'data-submito' => ($props['ajax'] ?? '') !== '' ? $props['ajax'] : null,
	'enctype' => $isPost && $hasFile ? 'multipart/form-data' : null,
], $props['attrs'] ?? []);

?>
<form<?= htmlAttributes($attributes) ?>>
	<?= $isPost && $csrf ? $session->CSRF->renderInput($csrf) : '' ?>
	<?php if (($props['return'] ?? '') !== ''): ?>
		<?= component('ui/input/hidden', ['name' => 'return', 'value' => $props['return']]) ?>
	<?php endif; ?>
	<?php if (!empty($props['honeypot'])): ?>
		<input type="text" name="website" tabindex="-1" autocomplete="off" aria-hidden="true" hidden>
	<?php endif; ?>
	<?= $hidden ?>

	<div class="row g-5">
		<?php foreach ($columns as $column): ?>
			<div<?= htmlAttributes(['class' => $column['class']]) ?>>
				<?= $column['html'] ?>
			</div>
		<?php endforeach; ?>
		<?php if ($submit): ?>
			<div class="col-12">
				<?= component('ui/button', $submit + ['type' => 'submit']) ?>
			</div>
		<?php endif; ?>
	</div>
</form>
