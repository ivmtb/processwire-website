<?php namespace ProcessWire;

/**
 * Contact form action: POST /actions/contact-form/
 *
 * Form markup:
 * ~~~~~
 * <form method="post" action="/actions/contact-form/">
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
 * Normal form posts are redirected back to the "return" URL with a flash message
 * ($session->message / $session->error). Requests sent with fetch() and the header
 * "X-Requested-With: XMLHttpRequest" get JSON: {ok: bool, message: string, errors: {}}.
 *
 * @var WireInput $input
 * @var Sanitizer $sanitizer
 * @var Session $session
 * @var Config $config
 * @var HookEvent $event
 *
 */

if(!$input->is('post')) return false; // 404 for anything but POST

/**
 * Send the response: JSON for AJAX, otherwise redirect back with a flash message
 *
 */
$respond = function(bool $ok, string $message, array $errors = []) use ($config, $session, $input, $sanitizer) {
	if($config->ajax) {
		if(!$ok) http_response_code(422);
		return ['ok' => $ok, 'message' => $message, 'errors' => $errors];
	}
	if($ok) {
		$session->message($message);
	} else {
		$session->error($message);
		foreach($errors as $error) $session->error($error);
	}
	// only allow local paths as the return URL
	$return = (string) $input->post('return');
	$return = str_starts_with($return, '/') && !str_starts_with($return, '//') ? $sanitizer->url($return) : '/';
	$session->location($return ?: '/');
};

if(!$session->CSRF->hasValidToken('contact-form')) {
	return $respond(false, 'Your session expired. Please reload the page and try again.');
}

// honeypot: bots fill in the hidden field, pretend it worked
if(strlen((string) $input->post('website'))) {
	return $respond(true, 'Thank you, your message has been sent.');
}

$name = $sanitizer->text($input->post('name'), ['maxLength' => 100]);
$email = $sanitizer->email($input->post('email'));
$message = $sanitizer->textarea($input->post('message'), ['maxLength' => 5000]);

$errors = [];
if($name === '') $errors['name'] = 'Please enter your name.';
if($email === '') $errors['email'] = 'Please enter a valid email address.';
if($message === '') $errors['message'] = 'Please enter a message.';

if(!captchaIsValid()) $errors['captcha'] = 'Please solve the sum again.';

if(count($errors)) {
	return $respond(false, 'Please correct the errors below.', $errors);
}

$to = $config->adminEmail;
if(!$to) {
	$event->wire()->log->error('contact-form: $config->adminEmail is not set');
	return $respond(false, 'Your message could not be sent. Please try again later.');
}

$sent = wireMail()
	->to($to)
	->from($to)
	->replyTo($email, $name)
	->subject("Contact form: $name")
	->body("Name: $name\nEmail: $email\n\n$message")
	->send();

if(!$sent) {
	$event->wire()->log->error("contact-form: mail to $to failed");
	return $respond(false, 'Your message could not be sent. Please try again later.');
}

$session->CSRF->resetToken('contact-form');

return $respond(true, 'Thank you, your message has been sent.');
