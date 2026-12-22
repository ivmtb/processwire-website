# Actions

An action is a PHP file that handles one request without a page in the page tree: form submissions, AJAX endpoints, webhooks. A request to `/actions/{name}/` runs `site/templates/actions/{name}.php`.

```
site/templates/actions/
├── contact-form.php        POST /actions/contact-form/ (normal post, redirects)
├── contact-form-ajax.php   POST /actions/contact-form-ajax/ (Submito, JSON)
└── _contact-form.php       shared code (starts with "_", so it can't be requested)
```

The example to copy is the contact form: these three files.

## Routing

The Website module registers a URL hook in `ready()`:

```php
$this->addHook('/actions/{action}/?', $this, 'executeAction');
```

`Website::executeAction()` (in `site/modules/Website/Website.module.php`):

1. Accepts names of lowercase letters, digits and dashes only (`contact-form`, `stripe-webhook`). Anything else is a 404.
2. Returns a 404 when `actions/{name}.php` doesn't exist.
3. Loads `_func.php` and includes the action with every API variable (`$input`, `$sanitizer`, `$session`, `$config`, `$pages`, `$user`, ...) and `$event`, the `HookEvent`.

No `_init.php`, `_main.php` or layout runs for an action.

## Return value

| Action returns | Response |
| --- | --- |
| `array` | JSON |
| `string` | Sent as is, e.g. HTML from `component()` |
| `Page` | That page, rendered |
| `false` | 404 |
| nothing | Whatever the file echoed, or the redirect it made |

Set a status code with `http_response_code()` before returning, e.g. `422` for validation errors.

## Writing an action

Follow this order:

1. **Doc block:** URL, method, the form markup or request format, and the responses.
2. **Method check:** `if (!$input->is('post')) return false;` for anything that changes data.
3. **CSRF** for forms on this site: render `$session->CSRF->renderInput('contact-form')` in the form, check `$session->CSRF->hasValidToken('contact-form')` in the action, call `resetToken()` after success. Webhooks check the sender's signature instead.
4. **Honeypot** for public forms: a hidden `website` field. When a bot fills it in, respond with success and do nothing.
5. **Sanitize** every input with `$sanitizer` (`text`, `email`, `textarea`, `int`, ...) and a `maxLength`.
6. **Validate** and collect errors per field: `$errors['email'] = 'Please enter a valid email address.'`.
7. **Do the work:** `wireMail()`, `$pages->save()`, an API call.
8. **Log failures** with `$event->wire()->log->error('contact-form: …')`. Visitors only see a general message.
9. **Respond.**

## Kinds of request

When a form is sent in more than one way, give each its own action and put the checks and the work in a shared `_` file, as `sendContactForm()` in `_contact-form.php` does. It returns `ok`, `message` and `errors`; the actions only respond.

**Normal form post.** Set a flash message (`$session->message()` / `$session->error()`) and redirect to the `return` URL that the form posted. Only local paths are accepted (starts with `/`, not `//`), so the action can't redirect visitors to another site.

```html
<form method="post" action="/actions/contact-form/">
	<?= $session->CSRF->renderInput('contact-form') ?>
	<input type="hidden" name="return" value="<?= $page->url ?>">
	<input type="text" name="website" tabindex="-1" autocomplete="off" hidden>
	…
</form>
```

**Submito.** [Submito](https://submito.kreativan.dev) (`site/templates/lib/submito/`) validates a form in the browser from its HTML attributes and sends it with `fetch()`. Give `ui/form/form` the prop `'ajax' => '/actions/contact-form-ajax/'`; `assets/js/forms.js` does the rest, and `action` stays the fallback without JavaScript. The action returns JSON, with status `422` when it failed:

```json
{ "status": "error", "message": "", "errors": { "email": "Please enter a valid email address." }, "captcha": { "captcha": "4 + 7" } }
```

- `message` is shown in a dialog, `errors` at the fields. Leave `message` empty when there are field errors, or both appear.
- `captcha` is only for forms with a captcha field: field name => `captchaQuestion()`. A question can be answered once, so the form needs the new one.
- Both actions check the same CSRF token, which is named after the form's `action`. Don't reset it in the AJAX action: the form stays on the page.
- Submito doesn't send `X-Requested-With`, so `$config->ajax` is false.

## The form side

- The form markup is a component: `elements/contact-form`, or `<page>/…` when one page uses it. See [Components](components.md).
- It renders the CSRF input, the honeypot and the hidden `return` field.
- It accepts `errors` and `values` props, so it can be rendered again after a failed submission.
- Its field names match the names the action reads.

## Flash messages

After a normal form post, the visitor lands back on the page with a flash message in the session. The page has to display it. Render `$session->messages('all')` and `$session->errors('all')` (without `'all'` they are empty after the redirect), then call `$session->removeNotices()`, in a `global/` component that the layout includes.

> Only `contact/form` does this so far, for its own form. There is no global component yet, so a normal (non-AJAX) form post from any other page gives no visible feedback.

## Checklist

- [ ] File name matches the URL; the doc block describes request and response.
- [ ] Actions that change data return `false` for non-POST requests.
- [ ] CSRF token (forms) or signature (webhooks) is checked.
- [ ] Every input is sanitized and length-limited; required fields are validated.
- [ ] Redirects go to local paths only.
- [ ] Failures are logged; visitors see a general message.
- [ ] Works as a normal post, and with Submito if the form uses it.
