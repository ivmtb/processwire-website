# DartSass

A ProcessWire module that compiles SCSS with the [Dart Sass](https://sass-lang.com/dart-sass/) binary,
so modern Sass (`@use`, `@forward`, `sass:math`) works. Bootstrap 6 needs it, and PHP compilers such as scssphp don't support it.

## Usage

```php
<link rel="stylesheet" href="<?= $sass->compile('assets/scss/main.scss', 'assets/css/main.css') ?>">
```

Paths are relative to `/site/templates/`. You get back the CSS URL with a cache-busting `?v=` query.

Write your styles in `site/templates/assets/scss/main.scss`, then save and reload. To configure Bootstrap:

```scss
@use "bootstrap/scss/bootstrap" with (
	$enable-shadows: false,
);
```

## How it works

1. On each `compile()` call, the module checks whether any `.scss` file is newer than the CSS.
   It watches the entry file's folder and `lib/`.
2. If so, it runs `sass` (installed in DDEV by `.ddev/web-build/Dockerfile.sass`), then
   prefixes custom properties (`--gap` becomes `--bs-gap`) as Bootstrap's own build does.
3. Otherwise it serves the existing file. Checking takes a few milliseconds.

It compiles only when `$config->debug` is on. Commit `assets/css/main.css`; production serves it
and needs no binary.

When compiling fails, Tracy shows the Sass error and it is logged to `dart-sass`.

## Good to know

- Your own custom properties get the `bs-` prefix too: in templates write `style="--bs-gap: 1rem"`.
- Upgrade Dart Sass: change `DART_SASS_VERSION` in the Dockerfile, then run `ddev restart`.
- For settings (`$config->dartSass`) and updating Bootstrap, see [API.md](API.md).
