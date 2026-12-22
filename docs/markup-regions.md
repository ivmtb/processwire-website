# Markup regions

Template files don't output a full HTML document. They output fragments that ProcessWire merges into the layout by element id. This is ProcessWire's [markup regions](https://processwire.com/docs/front-end/output/markup-regions/) feature, enabled in `site/config.php`:

```php
$config->useMarkupRegions = true;
$config->prependTemplateFile = '_init.php';
$config->appendTemplateFile = '_main.php';
```

## How it works here

1. The template file (e.g. `home.php`) runs and outputs elements with ids, such as `<main id="content">…</main>`.
2. `_main.php` runs after it and includes the layout (`layouts/default.php`), which outputs the full document starting with `<!DOCTYPE html>`.
3. ProcessWire takes everything output **before** the doctype, finds elements whose ids exist in the layout, and merges them in. Then it sends the merged document.

So the order of output is: template fragments first, layout document last. The layout defines where things can go; the template file decides what goes there.

## Regions in the default layout

| Id | Element | Use |
| --- | --- | --- |
| `html-head` | `<head>` | Rarely targeted directly |
| `head` | `<region id="head"></region>` inside `<head>` | Page-specific `<meta>`, `<link>`, `<script>` |
| `html-body` | `<body>` | Add a class or attribute to `<body>` |
| `content` | `<main id="content">` | The page content; every template file fills this |

`<region>` (or `<pw-region>`) is a placeholder tag. It is removed from the final output and leaves only its content.

Every layout must keep these ids, so template files work with any layout. See [Layouts](layouts.md).

## Template file example

```php
<?php

namespace ProcessWire;

/** @var Page $page */

$page->layout = 'default';
?>

<region id="head">
	<meta name="description" content="<?= $page->summary ?>">
</region>

<main id="content">
	<?= component('home/hero', ['title' => $page->title]) ?>
</main>
```

## Actions

By default an element with the same id **replaces** the layout's element and merges its attributes. Add a `pw-*` attribute for anything else:

```html
<!-- replace (default) -->
<main id="content">…</main>

<!-- append / prepend inside a region -->
<div id="content" pw-append><p>Added at the end of #content</p></div>
<p pw-prepend="content">Added at the start of #content</p>

<!-- insert next to a region -->
<div pw-before="content" class="alert">Before #content</div>
<div pw-after="content">After #content</div>

<!-- remove a region -->
<div pw-remove="content"></div>

<!-- change attributes only -->
<body id="html-body" class="page-home" pw-append></body>
<body id="html-body" class="-min-vh-100" pw-append></body>   <!-- a leading "-" removes a class -->
```

- Every `pw-*` attribute also works as `data-pw-*`.
- `pw-id="name"` (or `data-pw-id`) can stand in for `id` when the element shouldn't keep that id in the output.
- `pw-optional` on a layout element removes it when nothing fills it, e.g. `<aside id="sidebar" pw-optional></aside>`.

## htmx and partial output

`_main.php` returns early when the request has `?htmx=1`, so no layout is rendered. Without a doctype, ProcessWire doesn't merge anything: it removes `<region>` tags and sends the template file's output as it is. An htmx request to `/about/?htmx=1` therefore gets `<main id="content">…</main>` only, ready for `hx-swap="outerHTML"`.

For endpoints that aren't pages (forms, search), use [actions](actions.md) instead.

## Rules and gotchas

- Put all template output inside region elements. Output that matches no region in the layout is dropped.
- Use each region id once per template file; the second one replaces the first.
- Ids must be unique in the whole document. Components rendered inside `#content` must not reuse layout ids.
- Don't echo anything in the layout before `<!DOCTYPE html>`; it would be treated as region markup.
- With `$config->debug = true`, add `<!--PW-REGION-DEBUG-->` to the layout (before `</body>`) to see which regions were populated.
