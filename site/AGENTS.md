# Site conventions

This site started from ProcessWire's `site-ai` profile and has since been restructured: layouts,
Bootstrap 6 and SCSS compiled by the DartSass module. This file describes its structure and
conventions for AI agents (and people) building on it. Follow these conventions unless the site
owner asks otherwise. For the ProcessWire API itself, see `/AGENTS.md` in the installation root
and the `API.md` files in `/wire/`.

Project skills in `/.agents/skills/` cover specific areas in depth:

- `processwire-dart-sass`: styles, SCSS, Bootstrap 6 markup and JavaScript
- `processwire-website`: site settings, the `/system/` page, option lists, menus
- `processwire-migrations`: fields, templates, roles and permissions (schema changes)
- `htmx-guidance`, `htmx-debugging`: htmx 4 (official skills shipped with htmx)

## Output strategy: Markup Regions and layouts

`/site/config.php` enables Markup Regions, with `/site/templates/_init.php` prepended and
`/site/templates/_main.php` appended to every template file.

- `_main.php` includes a layout from `templates/layouts/`: the one named by `$page->layout`,
  else `default`. `$page->layout` is a runtime property set in the template file
  (`$page->layout = 'default';`), not a field.
- The layout defines the complete HTML document and its regions.
- A template file outputs only the regions it changes. An element with an `id` that matches
  an element in the layout replaces it. Use `pw-append`, `pw-prepend`, `pw-before`,
  `pw-after` or `pw-remove` attributes to do otherwise.
- Do not output a full `<html>` document from a template file, and do not mix in another
  output strategy (such as delayed output with `$content` variables).
- Docs: <https://processwire.com/docs/front-end/output/markup-regions/>

Region ids defined in `layouts/default.php`:

| id | Element | Default content |
|---|---|---|
| `html-head` | `<head>` | Meta tags, title, main stylesheet, Bootstrap JS, htmx |
| `head` | `<region>` | Empty: append page-specific tags here |
| `html-body` | `<body>` | Entire body |
| `content` | `<main>` | Empty: template files replace it |

With `?htmx=1` in the URL, `_main.php` includes no layout: the response is only what the
template file rendered, for htmx requests that swap a region
(`hx-get="/about/?htmx=1" hx-target="#content" hx-swap="outerHTML"`). Give region elements in
template files the same tag as in the layout (`<main id="content">`), since an `outerHTML` swap
puts the template's element in the page as it is.

For example, to add a stylesheet or script on one template only, output
`<link rel="stylesheet" href="…" pw-append="head">`.

The layout has no header, navigation or footer yet, and no page title or `body` output: the
template files decide what goes in `content`. A new layout goes in `layouts/<name>.php` and
must keep the `html-head`, `head`, `html-body` and `content` ids.

## Components

`templates/components/<name>/view.php` (currently `navbar` and `footer`) and `component()` in
`_func.php` are in progress: the views are empty and `component()` is not implemented yet.
Ask the site owner how components should work before building on them.

## Files

| File | Purpose |
|---|---|
| `templates/_init.php` | Prepended to template files. Shared variables (`$home`). Included on every render, so never declare functions here. |
| `templates/_func.php` | Shared functions, included once from `_init.php`. |
| `templates/_main.php` | Includes the layout. |
| `templates/layouts/default.php` | Document shell, region definitions, stylesheet and script tags. |
| `templates/home.php`, `templates/basic-page.php` | Template files. |
| `templates/components/` | Components (in progress, see above). |
| `templates/assets/scss/main.scss` | Site styles and Bootstrap configuration. Edit this. |
| `templates/assets/css/main.css` | Compiled from `main.scss`, committed. Never edit by hand. |
| `templates/assets/js/main.js` | Site script and list of Bootstrap JS components. Edit this. |
| `templates/assets/js/` | Other site scripts. |
| `templates/assets/images/` | Site images (logos, icons, backgrounds), not content images. |
| `templates/lib/bootstrap/` | Bootstrap 6.0.0-alpha.2: Sass source and JS modules (`js/dist/`). Never edit. |
| `templates/lib/floating-ui/`, `templates/lib/vanilla-calendar-pro/` | Dependencies of Bootstrap's JS, resolved by the import map from `initBootstrap()` in `_func.php`. Never edit. |
| `templates/lib/htmx/` | htmx 4.0.2 (`VERSION`). Never edit. Extensions come from the same npm package (`dist/ext/`). |
| `templates/admin.php` | Admin controller. Admin-only hooks go above the `require`. |
| `classes/HomePage.php`, `classes/BasicPagePage.php` | Custom Page classes. |
| `init.php`, `ready.php` | Site-wide hooks and bootstrap code. |
| `migrate.php` | RockMigrations entry point (installs site modules such as DartSass). |

## Fields and templates

| Field | Type | Notes |
|---|---|---|
| `title` | `FieldtypePageTitle` | Entity-encoded for output. |
| `summary` | `FieldtypeTextarea` | Plain text (`contentType` 0), entity-encoded for output. Used in page headers, meta descriptions and listings. |
| `body` | `FieldtypeTextarea` | Rich text via `InputfieldTinyMCE` (`contentType` 1, HTML Purifier on). Output as HTML. |
| `image` | `FieldtypeImage` | Single image: `maxFiles` 1, `outputFormat` 2, so the value is a `Pageimage` or `null`. |

Templates `home` and `basic-page` both use `title`, `summary`, `body` and `image`.

Make schema changes with migrations (`processwire-migrations` skill), not in the admin. When
creating fields:

- Use `InputfieldTinyMCE` with `contentType` 1 for rich text. Never CKEditor.
- Add `TextformatterEntities` to plain text fields that are output in markup.
- Set `outputFormat` explicitly on file and image fields: 2 for a single value, 1 for
  multiple. Name single-value fields in the singular (`image`) and multi-value fields in
  the plural (`images`).

## Page classes

`$config->usePageClasses` is enabled. A template named `blog-post` automatically uses
class `BlogPostPage` in `/site/classes/BlogPostPage.php` when that file exists. Page
classes extend `Page` and should document their fields with `@property` annotations.
Put logic specific to a template’s pages in its Page class rather than in template files.

## Styles: Bootstrap 6 and SCSS

Details and Bootstrap 5 → 6 renames: `processwire-dart-sass` skill. In short:

- Styles are SCSS in `templates/assets/scss/`, compiled by the DartSass module (`$sass`) with
  the Dart Sass binary into `assets/css/main.css`. In debug mode the CSS rebuilds on the next
  request after a change; commit the compiled file with the SCSS.
- Bootstrap 6 (alpha) is the framework. Configure it through `with()` on its `@use` in
  `main.scss`, and override styles below it. Never edit `lib/bootstrap/`.
- Bootstrap 6 is not Bootstrap 5: many classes were renamed (`.md:d-none`,
  `.btn-solid theme-primary`, `.dialog`, `.drawer`, `.menu`). Check that a class exists in
  `assets/css/main.css` before using it.
- All custom properties in the output get the `bs-` prefix. In SCSS write `var(--gap)`; in
  markup write `style="--bs-gap: 1rem"`.
- Use the Sass module system (`@use`, `@forward`), never `@import`. No scssphp, Node, npm,
  PostCSS or CDN copies.
- Link other assets through `$config->versionUrl($url, true)`, so browsers fetch a file again
  after it changes. `$sass->compile()` already adds a version to the stylesheet URL.
- Keep pages usable at narrow and wide widths. Bootstrap 6 supports Chrome/Edge 138,
  Firefox 147 and Safari 26 and up, so modern CSS needs no fallbacks.

## JavaScript

- Bootstrap's JS is loaded per component: `templates/assets/js/main.js` has one `import` line for
  each, and only `drawer` and `menu` (navbar) are on. Uncomment the line when you use another
  component, otherwise its `data-bs-*` attributes do nothing. Don't also load Bootstrap's full bundle. The
  components work through `data-bs-*` attributes (`data-bs-toggle="dialog"`, `"drawer"`,
  `"menu"`, …) and need no setup code. There is no jQuery.
- htmx 4 is loaded on every page (`lib/htmx/htmx.min.js`, global `htmx`). It is htmx 4, not 2:
  inheritance needs `:inherited`, events are named `htmx:before:request` and so on, and
  4xx/5xx responses are swapped. Follow the `htmx-guidance` skill, not memory of htmx 2. The
  admin's Menu Manager uses its own htmx 2 copy (`site/modules/Website/assets/`); don't mix them.
- Site scripts go in `templates/assets/js/`, as vanilla JavaScript loaded with
  `type="module"`.
- Enhance progressively: content must stay readable without JavaScript.

## Hooks

- Hooks affecting both the front end and the admin: `/site/ready.php` or `/site/init.php`,
  or a file included from either.
- Front-end-only hooks: `/site/templates/_init.php` (or `_func.php` for functions).
- Admin-only hooks: `/site/templates/admin.php`, above the `require` line.
- Do not create a module just to hold hooks. Create a module only when the site needs
  module features such as configuration, install/uninstall, permissions or a reusable API.

## Output safety

- `title` and `summary` are already entity-encoded by `TextformatterEntities` when
  output formatting is on (the default on the front end). Do not encode them again.
- `body` is HTML (purified on input). Output it directly.
- Entity-encode any other text that is not already encoded, e.g. with
  `$sanitizer->entities()`, and anything from user input.

## Images

Image fields may be empty. Check before output, so a missing image never causes errors,
warnings or a broken `<img>`:

```php
<?php if ($page->image): ?>
	<img src="<?= $page->image->width(1200)->url ?>" alt="<?= $page->image->description ?>" class="img-fluid">
<?php endif ?>
```

Design layouts to work both with and without the image.
