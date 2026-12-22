<?php namespace ProcessWire;

/**
 * Contact form action for Submito: POST /actions/contact-form-ajax/
 *
 * Takes the same fields as contact-form.php, including its CSRF token ("contact-form"), and
 * responds with JSON in the format Submito expects (status 422 when it failed):
 *
 * ~~~~~
 * {"status": "success", "message": "Thank you, …", "errors": {}, "captcha": {"captcha": "4 + 7"}}
 * {"status": "error", "message": "", "errors": {"email": "Please enter …"}, "captcha": {…}}
 * ~~~~~
 *
 * - message: shown in a dialog. Empty when there are field errors: those are shown at the fields
 * - captcha: field name => current question, because each one can be answered only once.
 *   assets/js/forms.js puts it in the label
 *
 * @var WireInput $input
 *
 */

if(!$input->is('post')) return false; // 404 for anything but POST

include_once __DIR__ . '/_contact-form.php';

$result = sendContactForm();

if(!$result['ok']) http_response_code(422);

// The CSRF token isn't reset after success: the form stays on the page and can be sent again
return [
	'status' => $result['ok'] ? 'success' : 'error',
	'message' => $result['errors'] ? '' : $result['message'],
	'errors' => (object) $result['errors'],
	'captcha' => ['captcha' => captchaQuestion()],
];
