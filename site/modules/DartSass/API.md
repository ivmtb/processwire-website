# DartSass

Compiles SCSS with the [Dart Sass](https://sass-lang.com/dart-sass/) standalone binary. On
each `compile()` call the CSS is rebuilt if any watched source file is newer than the output;
otherwise the existing file is served. Unlike scssphp, Dart Sass supports the Sass module
system (`@use`, `@forward`, `sass:math`, …), which Bootstrap 6 requires.

API variable: `$sass` (or `wire('sass')`).

## Usage

```php
// in a template; paths are relative to /site/templates/ (or absolute)
<link rel="stylesheet" href="<?= $sass->compile('assets/scss/main.scss', 'assets/css/main.css') ?>">
```

`compile()` returns the output URL with a cache-busting query: `/site/templates/assets/css/main.css?v=1766321234`.

## Development and production

- Compiling is on when `$config->debug` is true, unless `enabled` says otherwise.
- DDEV installs the binary in the web container: `.ddev/web-build/Dockerfile.sass`
  (change `DART_SASS_VERSION` there, then `ddev restart`).
- Commit the compiled CSS. Production serves it and needs no binary.
- When compiling fails, the error is logged to `dart-sass` and a `WireException` is thrown
  in debug mode (Tracy shows the Sass error). Outside debug mode the previous CSS is served.

## Settings

All optional, in `/site/config.php` (or `config-local.php`):

```php
$config->dartSass = [
	'enabled' => true,          // compile when sources change (default: $config->debug)
	'binary' => 'sass',         // Dart Sass executable (default: 'sass' on PATH)
	'style' => 'compressed',    // or 'expanded'
	'sourceMap' => false,       // write a .map next to the output (column-accurate only with 'expanded')
	'loadPaths' => ['lib'],     // @use lookup folders, relative to /site/templates/ or absolute
	'watch' => ['components'],  // more folders whose .scss/.sass/.css files trigger a rebuild
	'prefix' => 'bs-',          // custom property prefix, '' to disable
];
```

The entry file's folder and the load paths are always watched.

## Custom property prefix

Bootstrap 6's Sass emits unprefixed custom properties (`--gutter-x`); its own build adds
`bs-` with PostCSS (`postcss-prefix-custom-properties`), and its JavaScript reads the prefixed
names. DartSass does the same in PHP after compiling: declarations, the first argument of
`var()` and `@property` names get the prefix; names already starting with `--bs-` or `--bd-`
are left alone. The output has the same custom property names as Bootstrap's `dist/css`.

It applies to everything in the output, site styles included. In SCSS write `var(--gap)`;
in markup use the prefixed name: `style="--bs-gap: 1rem"`.

`$sass->prefixCustomProperties($css, 'bs-')` is public for use on other CSS.

## Bootstrap

Bootstrap 6 lives in `/site/templates/lib/bootstrap/` (`scss/`, `js/`, `VERSION`), copied
from the npm package. With the default load path `lib`:

```scss
@use "bootstrap/scss/bootstrap" with (
	$enable-shadows: false,
);
```

To update, replace `scss/` and `js/dist/` (the package's `js/dist/**/*.js`) from the new package
(`https://registry.npmjs.org/bootstrap/-/bootstrap-<version>.tgz`) and update `VERSION`.
Check the package's `peerDependencies` too: `lib/floating-ui/` and `lib/vanilla-calendar-pro/` hold
the browser ESM builds, renamed from `.mjs` to `.js`. Copy without preserving file dates
(npm's are from 1985), because browsers use them to decide how long to cache.
