<?php namespace ProcessWire;

/**
 * Shared by the two contact form actions, which only differ in how they respond:
 * contact-form.php (redirect) and contact-form-ajax.php (JSON). Can't be requested itself.
 *
 */

/**
 * Check the posted contact form and send it to $config->adminEmail
 *
 * Reads name, email, message, captcha and the honeypot "website" from $input->post.
 *
 * @return array{ok: bool, message: string, errors: array<string, string>} Errors are by field name
 *
 */
function sendContactForm(): array {

	$input = wire()->input;
	$sanitizer = wire()->sanitizer;

	$result = fn(bool $ok, string $message, array $errors = []) => [
		'ok' => $ok,
		'message' => $message,
		'errors' => $errors,
	];

	if(!wire()->session->CSRF->hasValidToken('contact-form')) {
		return $result(false, 'Your session expired. Please reload the page and try again.');
	}

	// honeypot: bots fill in the hidden field, pretend it worked
	if(!empty($input->post('website'))) {
		return $result(true, 'Thank you, your message has been sent.');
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
		return $result(false, 'Please correct the errors below.', $errors);
	}

	$to = wire()->config->adminEmail;
	if(!$to) {
		wire()->log->error('contact-form: $config->adminEmail is not set');
		return $result(false, 'Your message could not be sent. Please try again later.');
	}

	$sent = wireMail()
		->to($to)
		->from($to)
		->replyTo($email, $name)
		->subject("Contact form: $name")
		->body("Name: $name\nEmail: $email\n\n$message")
		->send();

	if(!$sent) {
		wire()->log->error("contact-form: mail to $to failed");
		return $result(false, 'Your message could not be sent. Please try again later.');
	}

	return $result(true, 'Thank you, your message has been sent.');
}
