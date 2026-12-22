<?php

namespace ProcessWire;

/**
 * Component: captcha
 *
 * Asks for the sum of two numbers, e.g. "What is 3 + 5?". Always required and never filled in
 * again. It only protects a form whose action checks the answer:
 *
 * ~~~~~
 * // form
 * <?= component('ui/input/captcha') ?>
 *
 * // as a field of ui/form/form
 * ['type' => 'captcha', 'name' => 'captcha']
 *
 * // action
 * if (!captchaIsValid()) $errors['captcha'] = 'Please solve the sum again.';
 * ~~~~~
 *
 * Props:
 * - name (string): Default 'captcha'. Give each form on a page its own name, and pass the same
 *   name to captchaIsValid()
 * - label (string): '{question}' is replaced by the sum (default 'What is {question}?')
 * - help (string): Text below the control
 * - error (string): Error message, also marks the control as invalid
 * - id (string): Default 'field-{name}'
 * - attrs (array): Extra attributes for the control
 *
 */

/** @var array $props */

$name = ($props['name'] ?? '') !== '' ? $props['name'] : 'captcha';
$label = $props['label'] ?? 'What is {question}?';

echo component('ui/input/text', array_merge($props, [
	'type' => 'text',
	'name' => $name,
	'label' => str_replace('{question}', captchaQuestion($name), $label),
	'value' => null,
	'required' => true,
	'autocomplete' => 'off',
	'attrs' => array_merge(['inputmode' => 'numeric'], $props['attrs'] ?? []),
]));
