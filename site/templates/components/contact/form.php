<?php

namespace ProcessWire;

/**
 * Component: contact form
 *
 * Form that posts to /actions/contact-form/, with the messages the action leaves in the
 * session when it redirects back here.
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
