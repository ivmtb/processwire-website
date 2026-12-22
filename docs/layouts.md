# Layouts

A layout is the HTML document around a page: `<head>`, assets, global components (navbar, footer) and the regions that template files fill. Layouts live in `site/templates/layouts/`.

```
site/templates/layouts/
└── default.php     the fallback layout
```

## Picking a layout

Set `$page->layout` at the top of a template file, before any output:

```php
<?php

namespace ProcessWire;

/** @var Page $page */

$page->layout = 'landing';   // renders layouts/landing.php
?>

<main id="content">
	…
</main>
```

`_main.php`, which runs after every template file, includes `layouts/{$page->layout}.php`, or `layouts/default.php` when `$page->layout` is empty:

```php
if (!empty($page->layout)) {
	include $config->paths->templates . "layouts/{$page->layout}.php";
} else {
	include $config->paths->templates . "layouts/default.php";
}
```

Set it explicitly, even for `default`, so it's clear which frame a template uses. The value can also be set conditionally, e.g. `$page->layout = $input->get('print') ? 'print' : 'default';`.

The layout name only ever comes from template code. Never set it from request input without checking it against a list of known layouts.

## The default layout

`layouts/default.php` contains:

- `<head id="html-head">` with `component('global/meta')` (charset, viewport, `<title>`, description, canonical, hreflang, Open Graph), the compiled stylesheet (`$sass->compile(...)`), Bootstrap JS and Submito, and an empty `<region id="head">` for page-specific tags.
- `<body id="html-body">` with `component('global/navbar', [...])`, the `<main id="content">` slot and `component('global/footer')`.

## Meta tags

`global/meta` fills its tags from the page's SEO tab (field `seo`) and, where that is empty or missing, from its title, summary and image. To override both, set `$page->metaTags` in the template file, before any output:

```php
$page->metaTags = ['title' => 'Search results', 'noindex' => true];
```

The props are listed at the top of `components/global/meta.php`.

`<html lang>` and the hreflang tags both use `languageCode()` from `_func.php`. It returns the language's name, so name languages by their code (`de`, `pt-br`). The main language, always named `default` in ProcessWire, is `en`.

## Adding a layout

1. Copy `layouts/default.php` to `layouts/<name>.php`.
2. Keep the region ids: `html-head`, `head`, `html-body`, `content`. Template files target these ids, so a layout without them silently drops content. See [Markup regions](markup-regions.md).
3. Keep the same `<head>` assets unless the layout really needs different ones.
4. Change only the frame: which global components render, the body classes, the wrappers around `#content`.

Create a new layout only when the frame differs, for example:

| Layout | Frame |
| --- | --- |
| `default` | Navbar, content, footer |
| `landing` | Minimal header, full-width content, no footer navigation |
| `auth` | Centred card, no navigation |
| `blank` | Document and assets only (embeds, print) |

When only the content inside `#content` differs, use [components](components.md) instead of a new layout.

## What belongs in a layout

- The document, `<head>` and asset includes.
- Global components: `component('global/navbar')`, `component('global/footer')`, and site-wide pieces such as a cookie banner or flash messages.
- Region placeholders.

Page content, page-specific components and page-specific scripts go in template files.
