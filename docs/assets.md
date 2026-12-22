# Assets

Static front-end files live in `site/templates/assets/`. Third-party libraries (Bootstrap, Submito) live in `site/templates/lib/` and aren't edited.

```
site/templates/assets/
├── scss/      source styles: main.scss and partials
├── css/       compiled output (main.css); never edit by hand
├── js/        site scripts, one file per feature
├── images/    design images: logo, icons, backgrounds
└── fonts/     self-hosted web fonts (.woff2)
```

## SCSS and CSS

Styles are compiled by the DartSass module, available as `$sass`. [Styles](styles.md) explains the design settings, compiling and production. The layout links the result:

```php
<link rel="stylesheet" href="<?= $sass->compile('assets/scss/main.scss', 'assets/css/main.css') ?>">
```

In debug mode, `compile()` rebuilds `main.css` when any `.scss` file in `assets/scss/` or `lib/` is newer than the output. Outside debug mode it serves the committed `main.css` as it is. It returns the URL with a `?v=` query, so don't also wrap it in `$config->versionUrl()`.

- Change colors, fonts, radius and similar basics in `_variables.scss`.
- `main.scss` loads Bootstrap 6 part by part, passes it the values from `_variables.scss`, then adds site styles.
- Put larger sets of styles in partials named after the component or feature they style (`_navbar.scss`, `_faq.scss`), and `@use` them from `main.scss`.
- A partial that needs Bootstrap's mixins or variables loads them itself; `@use` doesn't share them between files.
- Custom properties are prefixed when compiled: write `var(--gap)` in SCSS, it becomes `var(--bs-gap)` in CSS. Use the prefixed name in markup.
- Commit `assets/css/main.css` together with the SCSS change.
- Compile errors are logged to `site/assets/logs/dart-sass.txt`.

Use Bootstrap utilities and components before writing custom CSS.

## JavaScript

- Plain ES modules, no build step. One file per feature: `navbar.js`, `faq.js`.
- Include scripts with `$config->versionUrl()`, so browsers fetch a new version after a change:

  ```php
  <script type="module" src="<?= $config->versionUrl($config->urls->templates . 'assets/js/faq.js', true) ?>"></script>
  ```

- Site-wide scripts go in the layout. Scripts for one page go in that template file's `<region id="head">`.
- Prefer Bootstrap's data API over custom JavaScript where it fits.

### Adding htmx

The front end doesn't include htmx. When a site needs it:

1. Save `htmx.min.js` from the `htmx.org` npm package (version 4) to `site/templates/lib/htmx/`.
2. Load it in the layout's `<head>`:

   ```php
   <script defer src="<?= $config->versionUrl($config->urls->templates . 'lib/htmx/htmx.min.js', true) ?>"></script>
   ```

3. Let [actions](actions.md) return HTML from `component()`. htmx requests have the header `HX-Request: true`; `$config->ajax` is false for them.

The skills `htmx-guidance` and `htmx-debugging` cover htmx 4. The Menu Manager in the admin has its own copy of htmx 2 and doesn't depend on this.

## Images

- Only design images that belong to the theme: logo, icons, backgrounds, placeholders. Prefer SVG for logos and icons.
- Link them with `$config->urls->templates . 'assets/images/logo.svg'`.
- Content images (photos, page images) go in ProcessWire image fields, so editors can change them and `$image->size()` can resize them. The site logo is a setting on the system page (see [Website module](website-module.md)).

## Fonts

All fonts are self-hosted. **Don't load fonts from Google Fonts, Adobe Fonts or any other CDN**: no `<link>` to `fonts.googleapis.com` and no CSS `@import` of a remote font. Remote fonts send visitor data to a third party, slow down the first render and break when the CDN is unreachable.

### Adding a font

1. Download the font as `.woff2`, from the font's own release, [Fontsource](https://fontsource.org) or [google-webfonts-helper](https://gwfh.mranftl.com). Prefer a variable font file over one file per weight, and take only the subsets (e.g. `latin`, `latin-ext`) and styles the design uses.
2. Save the files to `assets/fonts/<family>/`, e.g. `assets/fonts/inter/inter-variable.woff2`. Keep the font's licence file next to them.
3. Declare the font in `assets/scss/_fonts.scss`:

   ```scss
   @font-face {
   	font-family: "Inter";
   	src: url("../fonts/inter/inter-variable.woff2") format("woff2");
   	font-weight: 100 900;
   	font-style: normal;
   	font-display: swap;
   }
   ```

   Paths are relative to the compiled `assets/css/main.css`, hence `../fonts/`.

4. `@use "fonts";` first in `main.scss`, then point Bootstrap's font-family variables at the family.
5. Preload the main text font in the layout's `<head>`:

   ```php
   <link rel="preload" href="<?= $config->urls->templates ?>assets/fonts/inter/inter-variable.woff2" as="font" type="font/woff2" crossorigin>
   ```
