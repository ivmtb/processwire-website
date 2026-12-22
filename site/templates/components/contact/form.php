<?php

namespace ProcessWire;

/**
 * Component: contact form
 *
 * Sent by Submito to /actions/contact-form-ajax/. Without JavaScript it posts to
 * /actions/contact-form/, which redirects back here and leaves its messages in the session.
 *
 * ~~~~~
 * <?= component('contact/form') ?>
 * ~~~~~
 *
 */

/** @var Page $page */
/** @var Config $config */
/** @var Session $session */
/** @var Sanitizer $sanitizer */

// "all": after the redirect the messages are global notices, not the session object's own
$alerts = ['success' => $session->messages('all'), 'danger' => $session->errors('all')];
$session->removeNotices(); // shown once

?>
<?php foreach ($alerts as $theme => $notices): ?>
	<?php foreach ($notices as $notice): ?>
		<div class="alert theme-<?= $theme ?> mb-5" role="alert"><?= $sanitizer->entities1($notice->text) ?></div>
	<?php endforeach; ?>
<?php endforeach; ?>

<?= component('ui/form/form', [
	'id' => 'contact',
	'action' => $config->urls->root . 'actions/contact-form/',
	'ajax' => $config->urls->root . 'actions/contact-form-ajax/',
	'honeypot' => true,
	'return' => $page->url,
	'submit' => 'Send',
	'fields' => [
		['name' => 'name', 'label' => 'Name', 'required' => true, 'autocomplete' => 'name', 'attrs' => ['maxlength' => 100], 'col' => 'md:col-6'],
		['type' => 'email', 'name' => 'email', 'label' => 'Email', 'required' => true, 'col' => 'md:col-6'],
		['type' => 'textarea', 'name' => 'message', 'label' => 'Message', 'required' => true, 'rows' => 6, 'attrs' => ['maxlength' => 5000]],
		['type' => 'captcha', 'name' => 'captcha'],
	],
]) ?>
