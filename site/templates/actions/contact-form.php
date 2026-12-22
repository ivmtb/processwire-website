<?php namespace ProcessWire;

/**
 * Contact form action: POST /actions/contact-form/
 *
 * Handles the form as a normal post, for visitors without JavaScript. With JavaScript,
 * Submito sends the same form to contact-form-ajax.php.
 *
 * Form markup:
 * ~~~~~
 * <form method="post" action="/actions/contact-form/" data-submito="/actions/contact-form-ajax/">
 *   <?= $session->CSRF->renderInput('contact-form') ?>
 *   <input type="hidden" name="return" value="<?= $page->url ?>">
 *   <input type="text" name="website" tabindex="-1" autocomplete="off" hidden> <!-- honeypot -->
 *   <input type="text" name="name" required>
 *   <input type="email" name="email" required>
 *   <textarea name="message" required></textarea>
 *   <?= component('ui/input/captcha') ?>
 *   <button type="submit">Send</button>
 * </form>
 * ~~~~~
 *
 * The captcha is mandatory: a form without the "captcha" field is always rejected.
 *
 * Redirects back to the "return" URL with a flash message ($session->message / $session->error).
 *
 * @var WireInput $input
 * @var Sanitizer $sanitizer
 * @var Session $session
 *
 */

if(!$input->is('post')) return false; // 404 for anything but POST

include_once __DIR__ . '/_contact-form.php';

$result = sendContactForm();

if($result['ok']) {
	$session->CSRF->resetToken('contact-form');
	$session->message($result['message']);
} else {
	$session->error($result['message']);
	foreach($result['errors'] as $error) $session->error($error);
}

// only allow local paths as the return URL
$return = (string) $input->post('return');
$return = str_starts_with($return, '/') && !str_starts_with($return, '//') ? $sanitizer->url($return) : '/';
$session->location($return ?: '/');
