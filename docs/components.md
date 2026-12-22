# Components

A component is one PHP file that renders one piece of markup from the props it's given. Components live in `site/templates/components/`, grouped by how widely they are used.

```
site/templates/components/
├── global/      site-wide pieces rendered by layouts
│   ├── meta.php
│   ├── navbar.php
│   ├── footer.php
│   └── breadcrumbs.php
├── ui/          generic building blocks: button, dropdown, menu, card, input, badge, modal
│   ├── button.php
│   ├── form/    form.php, field.php (label, help and error around a control)
│   └── input/   one file per input type: text, email, select, checkbox, ...
├── elements/    reusable content sections: faq, pricing, testimonials, cta, feature-grid
└── home/        components only the home page uses
    └── hero.php
```

## Which folder

Use the first rule that fits:

1. Does a layout render it on (almost) every page? → `global/`
2. Is it a generic control that knows nothing about the content it shows? → `ui/`
3. Is it a full content section more than one page could use? → `elements/`
4. Otherwise → `<page>/`, named after the template (`home/`, `contact/`).

When a page component is needed on a second page, move it to `elements/` or `ui/` and update its calls. Don't render one page's components from another page.

Dependencies go one way: `ui/` components render nothing from other groups; `elements/` and page components may render `ui/` components; `global/` components don't depend on page components.

## Rendering a component

```php
<?= component('global/navbar', ['cta' => ['label' => 'Contact', 'url' => '/contact/']]) ?>
<?= component('elements/faq', ['items' => $page->faqs]) ?>
<?= component('home/hero.php', ['title' => $page->title]) ?>
```

`component(string $name, array $props = []): string` is defined in `site/templates/_func.php`:

- `$name` is the path below `components/`, with or without `.php`. Only letters, digits, `-`, `_` and `/` are allowed.
- Each prop becomes a variable in the component file, and `$props` holds all of them. `props` itself is a reserved name.
- ProcessWire API variables (`$page`, `$pages`, `$config`, `$sanitizer`, `$website`, ...) are available.
- A missing component throws a `WireException` when `$config->debug` is on. Otherwise it logs an error and renders nothing.

## Writing a component

One file per component, named in kebab-case. Use this structure:

```php
<?php

namespace ProcessWire;

/**
 * Component: faq
 *
 * Accordion of questions and answers.
 *
 * ~~~~~
 * <?= component('elements/faq', ['items' => $page->faqs, 'title' => 'Questions']) ?>
 * ~~~~~
 *
 * Props:
 * - items (PageArray|array): Items with `title` (question) and `body` (answer)
 * - title (string): Optional heading
 *
 */

/** @var array $props */

$items = $props['items'] ?? [];
$title = $props['title'] ?? '';
if (!count($items)) return;

?>
<section class="section">
	…
</section>
```

- **Doc block:** what it renders, a usage example and every prop with its type and default.
- **Props with defaults:** read them from `$props` with `??`, so missing props never cause warnings.
- **Early return** when required data is missing; the component then renders nothing.
- **Data through props:** `ui/` and `elements/` components don't read fields from `$page`. Page components and `global/` components may.
- **Escaping:** formatted field values are already safe. Escape plain strings from props with `$sanitizer->entities()`.
- **Styles:** use Bootstrap classes first. Component-specific SCSS goes in a partial named after it (`_faq.scss`); see [Assets](assets.md).
- **Ids:** don't use ids that the layout uses for regions. Make ids configurable through a prop when the component can appear twice on a page (see `global/navbar`'s `id` prop).

## Forms, inputs and buttons

`ui/form/form` builds a form from an array of fields. A field's `type` is the name of a file in `ui/input/`, and its other keys are the props of that component:

```php
<?= component('ui/form/form', [
	'id' => 'contact',
	'action' => '/actions/contact-form/',
	'honeypot' => true,
	'return' => $page->url,
	'submit' => 'Send',
	'fields' => [
		['name' => 'name', 'label' => 'Name', 'required' => true, 'col' => 'md:col-6'],
		['type' => 'email', 'name' => 'email', 'label' => 'Email', 'required' => true, 'col' => 'md:col-6'],
		['type' => 'textarea', 'name' => 'message', 'label' => 'Message', 'required' => true],
		['type' => 'captcha', 'name' => 'captcha'],
	],
]) ?>
```

- The CSRF token is added automatically for a post to `/actions/{name}/`. The honeypot is added only with `'honeypot' => true`.
- Add `'ajax' => '/actions/contact-form-ajax/'` to validate the form in the browser and send it with Submito; see [Actions](actions.md#kinds-of-request).
- Pass `values` and `errors` (both by field name) to show the form again after a failed submission.
- Inputs and `ui/button` also work on their own: `component('ui/input/email', ['name' => 'email', 'label' => 'Email'])`.
- For a captcha ("What is 3 + 5?"), add the field `['type' => 'captcha', 'name' => 'captcha']` and check it in the action: `if (!captchaIsValid()) $errors['captcha'] = 'Please solve the sum again.';`. Without that check it does nothing.
- To add an input type, add a file to `ui/input/`. Use `inputAttributes()` and `htmlAttributes()` from `_func.php` for its attributes and `ui/form/field` for its label, help and error.

All props are listed in the doc block of each component.

## Building from a design

1. Split each page of the design into sections and sort them into the four groups.
2. Collect repeated primitives (buttons, cards, inputs) as `ui/` components.
3. Build from the bottom up: `ui/`, then `global/` and `elements/`, then page components, then the template files.
4. Content that is hard-coded in the design becomes fields or props, never text inside the component.

## Checking calls

After moving or renaming components, list every call and check that each name matches a file:

```sh
grep -rn "component('" site/templates
```
