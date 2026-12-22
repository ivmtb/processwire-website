---
name: processwire-actions
description: Write actions, the endpoints in site/templates/actions/ that handle form submissions, AJAX and htmx requests, webhooks and other requests that need no page. Use when adding or changing a form handler, newsletter signup, search or filter endpoint, webhook receiver or any URL under /actions/, or when a design contains a form that has to do something.
---

# ProcessWire actions

An action is a PHP file that handles one request without a page in the page tree. A request to `/actions/{name}/` runs `site/templates/actions/{name}.php`. The router is `Website::executeAction()` in `site/modules/Website/Website.module.php`, registered as a URL hook in `ready()`. The module itself (settings, menus, options) is covered by the `processwire-website` skill.

The example to copy is `site/templates/actions/contact-form.php`.

## Files and names

```
site/templates/actions/
├── contact-form.php     POST /actions/contact-form/
├── newsletter.php       POST /actions/newsletter/
└── _helpers.php         shared code; cannot be requested
```

- Names are lowercase letters, digits and dashes (`^[a-z0-9]+(-[a-z0-9]+)*$`). Any other name returns a 404.
- Files that start with `_` hold shared code. Load them with `include_once __DIR__ . '/_helpers.php';`.
- Name an action after what it does (`contact-form`, `newsletter-subscribe`, `stripe-webhook`), not after the page that uses it.

## What the file gets

- All API variables: `$input`, `$sanitizer`, `$session`, `$config`, `$pages`, `$user`, `$log`, ...
- The functions in `_func.php`, including `component()`.
- `$event`, the `HookEvent` of the URL hook.

Output from `_init.php` and `_main.php` and the layouts doesn't apply. An action renders no layout.

## Return value

| Return | Response |
| --- | --- |
| `array` | Sent as JSON |
| `string` | Sent as is (e.g. HTML from `component()` for htmx) |
| `Page` | That page is rendered |
| `false` | 404 |
| nothing | Whatever the file echoed, or a redirect it made |

Set the status code with `http_response_code()` before returning, e.g. `422` for validation errors, `403` for a failed permission check.

## Structure

Follow this order, as `contact-form.php` does:

1. **Doc block** with the URL, the method, the form markup or request format, and what it responds with.
2. **Method check:** `if (!$input->is('post')) return false;` for anything that changes data.
3. **CSRF check** for forms rendered by this site: `$session->CSRF->renderInput('<action-name>')` in the form, `$session->CSRF->hasValidToken('<action-name>')` in the action, and `resetToken()` after success. Webhooks verify the sender's signature instead.
4. **Spam check** for public forms: a hidden honeypot field (`website`) that bots fill in. When it's filled, pretend it worked.
5. **Sanitize every input** with `$sanitizer` (`text`, `email`, `textarea`, `int`, `pageName`, ...) and give it a `maxLength`. Never use `$input->post()` values directly.
6. **Validate** and collect errors per field: `$errors['email'] = '...'`.
7. **Do the work:** send mail with `wireMail()`, save pages with `$pages->save()`, call an API.
8. **Log failures** with `$event->wire()->log->error('<action-name>: ...')`. Show the visitor a general message, never the technical error.
9. **Respond.**

## Responding to forms, fetch and htmx

One action can serve all three kinds of request. Use a `$respond` closure like the one in `contact-form.php`:

- **Normal form post:** set a flash message with `$session->message()` / `$session->error()` and redirect with `$session->location()` to the `return` URL posted by the form. Accept only local paths as the return URL (starts with `/`, not `//`), so the action can't be used as an open redirect.
- **fetch():** send the header `X-Requested-With: XMLHttpRequest`, which sets `$config->ajax`. Return JSON with the shape `['ok' => bool, 'message' => string, 'errors' => [field => message]]`.
- **htmx:** htmx sends `HX-Request: true`, not `X-Requested-With`, so `$config->ajax` is false. Detect it with `($_SERVER['HTTP_HX_REQUEST'] ?? '') === 'true'` and return HTML, ideally a component: `return component('elements/contact-form', ['errors' => $errors, 'values' => $values]);`. The form uses `hx-post="/actions/contact-form/"` and `hx-swap="outerHTML"`. For htmx attributes, response headers and swap strategies, follow the `htmx-guidance` skill (htmx 4); use `htmx-debugging` when a request doesn't fire or a swap doesn't happen.

When a form posts normally, the page it returns to must show the flash messages. Render `$session->messages('all')` and `$session->errors('all')` (without `'all'` they are empty after the redirect), then call `$session->removeNotices()`, in a `global/` component that the layout includes.

## Forms that call an action

- The form markup is a component (`elements/contact-form`, or `<page>/...` when only one page uses it). See the `processwire-frontend` skill.
- The component renders the CSRF input, the honeypot field and a hidden `return` field with `$page->url`.
- It accepts `errors` and `values` props, so the htmx response can render it again with messages and the visitor's input.
- Match its field names to the names the action reads.

## Checklist

- [ ] The file name matches the URL, and the doc block describes the request and the response.
- [ ] Non-GET actions return `false` for other methods.
- [ ] CSRF token (forms) or signature (webhooks) is checked.
- [ ] Every input is sanitized and length-limited, and required fields are validated.
- [ ] Redirects only go to local paths.
- [ ] Failures are logged, and visitors see a general message.
- [ ] Works as a normal form post, and with fetch or htmx if the form uses them.

## Related skills

- `processwire-frontend`: where the form component goes and how components, layouts and assets are structured.
- `htmx-guidance` and `htmx-debugging`: htmx forms and partial responses.
- `processwire-website`: the Website module, which routes `/actions/`, plus site settings an action may read.
- `processwire-migrations`: fields and templates when an action saves pages.
