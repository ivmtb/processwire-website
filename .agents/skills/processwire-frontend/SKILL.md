---
name: processwire-frontend
description: Folder structure and conventions for building this ProcessWire site's front end, covering components (global, ui, elements, page-specific), layouts, template files and assets (scss, css, js, images, self-hosted fonts). Use when building a site or page from scratch, from an example or reference site, or from a supplied design (HTML, Figma, screenshot, PDF or any other format), and whenever you add a component, layout, template file, stylesheet, script, image or font under site/templates.
---

# ProcessWire front end

Every page is built from three parts:

1. A **template file** (`site/templates/<template>.php`) that picks a layout and renders the page's content.
2. A **layout** (`site/templates/layouts/<name>.php`) that holds the HTML document: `<head>`, global components and the slot the content fills.
3. **Components** (`site/templates/components/<group>/<name>.php`) rendered with `component()`.

The site uses markup regions (`$config->useMarkupRegions = true`). `_init.php` runs before each template file and `_main.php` after it. `_main.php` includes the layout.

## Components

```
site/templates/components/
├── global/      site-wide pieces used by layouts: navbar, footer, breadcrumbs, cookie banner
├── ui/          generic UI primitives with no content of their own: button, dropdown, menu, card, input, badge, modal
├── elements/    reusable content sections built from ui pieces: faq, pricing, testimonials, cta, feature-grid
└── <page>/      components used by one page or template only: home/hero, contact/map
```

### Which folder

Use the first rule that fits:

1. Does a layout render it on (almost) every page? Use `global/`.
2. Is it a generic control or building block that knows nothing about the content it shows? Use `ui/`.
3. Is it a full content section that more than one page could use? Use `elements/`.
4. Otherwise it belongs to one page. Use `<page>/`, named after the template (e.g. `home/`, `contact/`).

When a page component is needed on a second page, move it to `elements/` (or `ui/`) and update its calls. Don't import one page's components from another page.

`ui` components shouldn't render other groups. `elements` and page components may render `ui` components. Keep `global` components independent of page components.

### Rendering

```php
<?= component('ui/button', ['label' => 'Get started', 'url' => $page->url]) ?>
<?= component('elements/faq', ['items' => $page->faqs]) ?>
<?= component('home/hero', ['title' => $page->title]) ?>
```

`component()` is defined in `site/templates/_func.php`. It accepts the name with or without `.php`. Each prop becomes a variable in the component, all of them together are in `$props`, and the ProcessWire API variables (`$page`, `$pages`, `$config`, `$sanitizer`, ...) are available too. `props` is a reserved prop name.

### Component file

One file per component, named in kebab-case. Start with a doc block that gives its purpose, usage and props, then read the props with defaults:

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
	...
</section>
```

- Return early, so nothing renders, when required data is missing.
- Pass data in through props. Don't read fields of `$page` inside `ui` or `elements` components. Page components and `global` components may read `$page`.
- Escape plain-text props that don't come from ProcessWire fields with `$sanitizer->entities()`.
- Use tabs for indentation.

## Layouts

Layouts live in `site/templates/layouts/<name>.php`, and `default.php` is the fallback. A template file picks one by setting `$page->layout` at the top, before any output:

```php
<?php

namespace ProcessWire;

/** @var Page $page */

$page->layout = 'landing';   // renders layouts/landing.php
?>

<main id="content">
	...
</main>
```

How it works: `_main.php` includes `layouts/{$page->layout}.php`, or `layouts/default.php` when no layout is set. With `?htmx=1` it skips the layout and outputs only what the template file rendered.

### Writing a layout

- Base a new layout on `layouts/default.php`, so the `<head>` assets (Sass via `$sass->compile()`, Bootstrap JS, htmx) stay the same.
- Give it the region ids that template files fill: at least `<main id="content">` and `<region id="head"></region>` inside `<head>`. A template file only replaces regions whose ids exist in the layout, so keep the same ids across layouts.
- Render global components here, not in template files: `component('global/navbar')`, `component('global/footer')`. Read the site name, logo and menus for them from the Website module (`$website->setting()`, `$website->menus()`); see the `processwire-website` skill.
- Create a separate layout only when the page frame really differs (e.g. `landing` without navigation, `auth` with a centred card, `blank`). For content differences inside the frame, use components.

## Template files

- One per ProcessWire template: `site/templates/<template>.php`.
- Set `$page->layout` first, then output `<main id="content">…</main>` (and `<region id="head">` for page-specific head tags).
- Compose the page from components. Keep markup in the template file to layout glue (sections, containers, grid).

## Forms and endpoints

Form submissions, AJAX/htmx endpoints and webhooks are actions in `site/templates/actions/`, served at `/actions/{name}/`. Write them by following the `processwire-actions` skill. The form markup itself is a component (`elements/` or `<page>/`).

## Assets

Static front-end files live in `site/templates/assets/`:

```
site/templates/assets/
├── scss/      source styles: main.scss plus partials (_fonts.scss, _navbar.scss, ...)
├── css/       compiled output (main.css), written by $sass->compile(); never edit by hand
├── js/        site scripts, one file per feature (e.g. navbar.js, faq.js)
├── images/    design images: logo, icons, backgrounds, placeholders
└── fonts/     self-hosted web fonts (.woff2)
```

- **scss:** `main.scss` loads Bootstrap and imports the partials with `@use`. Name partials after the component or feature they style (`_faq.scss` for `elements/faq`). Layouts include the compiled file with `$sass->compile('assets/scss/main.scss', 'assets/css/main.css')`. For how compiling, Bootstrap overrides and partials work, follow the `processwire-dart-sass` skill.
- **js:** Write plain ES modules with no build step. Include them in the layout, or in a template file's `<region id="head">`, through `$config->versionUrl()` so browsers fetch new versions:
  `<script type="module" src="<?= $config->versionUrl($config->urls->templates . 'assets/js/faq.js', true) ?>"></script>`
  Third-party libraries go in `site/templates/lib/`, not `assets/js/`.
- **images:** Put only design images here, the ones that are part of the theme. Content images (photos, page images) belong in ProcessWire image fields, so editors can change them and `$image->size()` can resize them. Prefer SVG for logos and icons. Link with `$config->urls->templates . 'assets/images/logo.svg'`.
- **fonts:** Self-host every web font. Don't load fonts from Google Fonts, Adobe Fonts or any other CDN (no `<link>` to fonts.googleapis.com, no CSS `@import` of a remote font). Download the font as `.woff2` instead. Sources: the font's own release, [Fontsource](https://fontsource.org) or [google-webfonts-helper](https://gwfh.mranftl.com). Prefer a variable font file over one file per weight. Save the files to `assets/fonts/<family>/` and declare them in `scss/_fonts.scss`:

  ```scss
  @font-face {
  	font-family: "Inter";
  	src: url("../fonts/inter/inter-variable.woff2") format("woff2");
  	font-weight: 100 900;
  	font-style: normal;
  	font-display: swap;
  }
  ```

  The paths are relative to the compiled `assets/css/main.css`, hence `../fonts/`. Load `_fonts` first in `main.scss`, then point Bootstrap's font-family variables at the family. Include only the subsets and styles the design uses. Preload the main text font in the layout's `<head>`:
  `<link rel="preload" href="<?= $config->urls->templates ?>assets/fonts/inter/inter-variable.woff2" as="font" type="font/woff2" crossorigin>`

## Building from a design or example

1. **Inventory the design.** List each page and break it into sections. For each section decide: global, ui, element or page-specific (see the rules above). Collect the repeated primitives (buttons, cards, inputs) as `ui` components.
2. **Layouts.** Find the distinct page frames. Usually `default` is enough; add others only when the frame differs.
3. **Data.** Map the content to ProcessWire templates and fields. Hard-coded copy in a design becomes fields or props, not text inside components. Create fields and templates as migrations (`processwire-migrations` skill), never only in the admin. Site-wide settings and menus go on the Website module's system page (`processwire-website` skill).
4. **Build bottom-up:** `ui/` first, then `global/` and `elements/`, then page components, then the layouts and template files.
5. **Assets.** Download the design's fonts into `assets/fonts/` (never link a font CDN) and export logos and icons to `assets/images/`. For styles, use Bootstrap 6 utilities and components first (see the `processwire-dart-sass` and `bootstrap-*` skills), then add partials under `assets/scss/` (see Assets above).
6. **Converting supplied HTML.** Split it along the section boundaries from step 1. Move the `<head>` and page frame into a layout, turn each section into a component with props, and replace sample text with field values.
7. **Check.** Run `grep -rn "component('" site/templates` and confirm that every name matches a file under `components/`. A missing one only logs an error when `$config->debug` is off.

## Related skills

- `processwire-actions`: form handlers and other endpoints under `/actions/`.
- `processwire-dart-sass`: compiling SCSS with `$sass`, Bootstrap 6 overrides, Bootstrap markup and JavaScript components.
- `bootstrap-*`: Bootstrap 6 components, utilities and colors in depth.
- `htmx-guidance`: htmx attributes and patterns for interactive components (`?htmx=1` renders a template file without its layout). `htmx-debugging` when a request or swap doesn't work.
- `processwire-website`: site settings, option lists and menus on the system page.
- `processwire-migrations`: creating and changing fields, templates and permissions.
