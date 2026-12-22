---
name: processwire-dart-sass
description: Front-end styling with the DartSass module (site/modules/DartSass, API variable $sass) and Bootstrap 6 alpha (site/templates/lib/bootstrap). Use when writing or changing site styles or SCSS, overriding Bootstrap variables, writing Bootstrap markup or classes in templates and components, using Bootstrap JavaScript components (dialog, drawer, menu, tooltip, combobox, datepicker), adding a stylesheet, fixing a Sass compile error, or updating Bootstrap or Dart Sass.
---

# Styles: DartSass + Bootstrap 6

Module docs: `site/modules/DartSass/API.md` (settings, prefixing, Bootstrap updates) and
`README.md`. This skill covers how to work with them.

## Files

```
site/templates/assets/scss/main.scss    entry file: Bootstrap config + site styles (edit this)
site/templates/assets/scss/_variables.scss  main design settings: colors, fonts, radius (edit this)
site/templates/assets/css/main.css      compiled output, committed (never edit by hand)
site/templates/assets/js/main.js        site script: list of Bootstrap JS components (edit this)
site/templates/assets/images/           site images (logos, icons, backgrounds)
site/templates/lib/bootstrap/           Bootstrap 6.0.0-alpha.2 (see VERSION): scss/, js/ (never edit)
site/templates/layouts/default.php      links main.css and the Bootstrap JS
.ddev/web-build/Dockerfile.sass         installs the Dart Sass binary in the DDEV web container
```

The layout does it like this:

```php
<link rel="stylesheet" href="<?= $sass->compile('assets/scss/main.scss', 'assets/css/main.css') ?>">
<?= initBootstrap() ?>
<script type="module" src="<?= $config->versionUrl($config->urls->templates . 'assets/js/main.js', true) ?>"></script>
```

`compile()` rebuilds when any `.scss` in `assets/scss/` or `lib/` is newer than the output (in debug
mode only), and returns the URL with a `?v=` query. Do not also wrap it in `$config->versionUrl()`.

## Writing styles

- Put site styles in `assets/scss/main.scss`, below the Bootstrap `@use` list. For larger sets, add partials
  (`assets/scss/_header.scss`) and `@use` them from `main.scss`. They are watched automatically.
  Styles in other folders (such as `components/`) need `'watch' => ['components']` in `$config->dartSass`.
- Sass module system only: `@use` and `@forward`, never `@import`. Use `sass:math`, `sass:map` and
  `sass:color` (`math.div()`, not `/` for division).
- `main.scss` loads Bootstrap part by part, one `@use` per component. Comment out a line to drop
  that part from the CSS; if a class is missing from `main.css`, check whether its line is commented out.
- Change colors, fonts, radius and similar basics in `assets/scss/_variables.scss`. `main.scss` passes
  them to Bootstrap (`_theme-colors.scss` builds the theme color maps from them).
- Spacing is in `_variables.scss` too: the `$spacers` scale (not Bootstrap's: `4` = 1rem, `6` = 2rem,
  `8` = 3rem), gutters, control and card padding. Give page sections `class="section"` (or
  `section-lg` for a hero) instead of `py-*`; both are responsive.
- Configure anything else in Bootstrap through `with()` on the `config` or `theme` line, which must stay above the
  other parts. The names are in `lib/bootstrap/scss/_config.scss` and `_theme.scss`:

```scss
@use "bootstrap/scss/config" with (
	$enable-shadows: false,
);
```

- A partial that needs Bootstrap's mixins or variables loads them itself, because `@use` is not
  global. Check `lib/bootstrap/scss/` for the right module (for example `mixins/`) before
  writing the `@use`.
- Prefer Bootstrap's CSS variables and utility classes over new Sass where they fit. Bootstrap 6
  themes mostly through custom properties (`--bs-*`, `.theme-*`).

## Custom property prefix (important)

After compiling, every custom property in the output gets the `bs-` prefix, yours included,
because Bootstrap's JavaScript reads `--bs-*` names.

- In SCSS write the name without the prefix: `--gap: 1rem; gap: var(--gap);` becomes `--bs-gap`.
- In markup and JS write the prefixed name: `style="--bs-gap: 1rem"`, `getPropertyValue('--bs-gap')`.
- Names that already start with `--bs-` or `--bd-` are left alone.

## Bootstrap 6 is not Bootstrap 5

Version 6 renames a lot, and memory of Bootstrap 5 will produce classes that don't exist. Before
using a class, check that it is in `assets/css/main.css` (`grep -c '\.dialog' assets/css/main.css`) or in
`lib/bootstrap/scss/`. Migration guide: https://getbootstrap.com/docs/6.0/guides/migration/

| Bootstrap 5 | Bootstrap 6 |
|---|---|
| `.d-md-none`, `.col-md-6`, `.navbar-expand-lg` | `.md:d-none`, `.md:col-6`, `.lg:navbar-expand` (breakpoint prefix with `:`) |
| `.btn-primary`, `.btn-outline-primary` | `.btn-solid theme-primary`, `.btn-outline theme-primary` (also `.btn-subtle`, `.btn-text`) |
| `.modal` | `.dialog` (`data-bs-toggle="dialog"`) |
| `.offcanvas` | `.drawer` (`data-bs-toggle="drawer"`) |
| `.dropdown-*` | `.menu-*` (`data-bs-toggle="menu"`) |
| `.form-select`, `.lead`, `.display-*`, `.text-bg-*` | removed |
| `$grid-breakpoints` | `$breakpoints`: xs 0, sm 576, md 768, lg 1024, xl 1280, 2xl 1536 |

Theme colors (`.theme-primary`, `-secondary`, `-success`, `-danger`, `-warning`, `-info`,
`-accent`, …) set `--bs-theme-*` variables that components such as buttons use.

Browser support starts at Chrome/Edge 138, Firefox 147 and Safari 26, with no fallbacks.
Modern CSS (`oklch()`, `color-mix()`, nesting, `@layer`, container queries) is fine.

## JavaScript

- `assets/js/main.js` imports Bootstrap per component (`import "bootstrap/menu.js";`) from
  `lib/bootstrap/js/dist/`. Only `drawer` and `menu` are on; uncomment the line of any other
  component you use, or it silently does nothing. Don't also load Bootstrap's bundle:
  every component would run twice. Floating UI and vanilla-calendar-pro live in `lib/` and are
  resolved by the import map that `initBootstrap()` (`_func.php`) outputs.
- There is no UMD build and no jQuery. Importing a component activates its `data-bs-*` attributes
  (toggles: `dialog`, `drawer`, `menu`, `collapse`, `tab`, `tooltip`, `popover`, `combobox`,
  `datepicker`, `toggler`, `button`, `nav-overflow`).
- Tooltips and popovers initialise themselves on first hover, focus or click: no setup code,
  unlike Bootstrap 5. For programmatic use, import it in a module script:
  `import Dialog from "bootstrap/dialog.js"` (default exports).
- `show()`, `hide()` and `toggle()` return promises.

## Verify a change

1. Request the page: `curl -sk -o /dev/null -w '%{http_code}\n' https://processwire-website.ddev.site/`.
   A Sass error returns 500 in debug mode (Tracy shows it in the browser).
2. Check `site/assets/logs/dart-sass.txt` for errors and warnings.
3. Confirm the rule is in `assets/css/main.css`, with prefixed custom properties.
4. Commit `assets/css/main.css` together with the SCSS change.

## Rules

- Don't add scssphp, Node, npm, Vite or PostCSS for styles: DartSass replaces them.
- Don't edit `lib/bootstrap/` or `assets/css/main.css`. Override in `main.scss`.
- Don't load Bootstrap from a CDN or add a second copy.
- Update Bootstrap by replacing `lib/bootstrap/scss/` and `js/dist/` from the
  npm tarball and updating `VERSION` (steps in API.md). Then check the migration guide for
  renamed classes used in templates.
- Update Dart Sass: change `DART_SASS_VERSION` in `.ddev/web-build/Dockerfile.sass`, then run `ddev restart`.
