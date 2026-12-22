# Styles (SCSS and Dart Sass)

Styles are written in SCSS and compiled to one CSS file by the DartSass module (`$sass`). There is no Node, npm or watcher: save a file and reload the page.

```
site/templates/assets/scss/
├── _variables.scss      main design settings: colors, fonts, radius (start here)
├── _theme-colors.scss   turns those colors into Bootstrap's theme maps; nothing to edit
├── _fonts.scss          @font-face rules for the self-hosted fonts
└── main.scss            entry file: loads Bootstrap part by part, then site styles
site/templates/assets/css/
└── main.css             compiled result, committed; never edit by hand
```

## Change colors, fonts and other basics

Edit `_variables.scss`:

```scss
$primary: #e4572e;
$font-heading: ("Playfair Display", serif);
$radius: 0;
```

| Group | Variables |
| --- | --- |
| Theme colors | `$primary`, `$secondary`, `$accent`, `$success`, `$danger`, `$warning`, `$info`, `$gray` |
| Page | `$body-bg`, `$body-color`, `$border-color`, `$link-color`, `$link-decoration`, `$heading-color` |
| Fonts | `$font-body`, `$font-heading`, `$font-mono`, `$font-size`, `$font-weight`, `$line-height`, `$heading-font-weight`, `$heading-line-height` |
| Shape | `$radius`, `$border-width`, `$enable-shadows`, `$enable-gradients` |
| Spacing | `$spacer` (base), `$spacers` (scale of `m-*`, `p-*`, `gap-*`, `g-*`), `$section-padding` and `$section-padding-lg` (classes `section`, `section-lg`), `$container-padding`, `$grid-gutter`, `$heading-margin`, `$paragraph-margin`, `$card-padding`, `$control-*` (buttons and inputs), `$navbar-padding-y` |

- Colors can be in any format. Shades, borders, subtle backgrounds, focus rings and the text color on top (white or dark) follow from each one.
- `$secondary: null` keeps Bootstrap's neutral gray, and `$font-heading: null` uses the body font.
- For a new font, add its files and `@font-face` rules first (see [Assets](assets.md)). When replacing the body font, also change the font preload in `layouts/default.php`.
- For any other Bootstrap variable, add it to the `with()` maps in `main.scss`. The names are in `site/templates/lib/bootstrap/scss/` (`_config.scss`, `_theme.scss`, `_root.scss`).

## How compiling works

The layout links the stylesheet with:

```php
<link rel="stylesheet" href="<?= $sass->compile('assets/scss/main.scss', 'assets/css/main.css') ?>">
```

On each page request, when `$config->debug` is on:

1. The module checks whether a source file in `assets/scss/` or `lib/` is newer than `main.css`.
2. If so, it runs the `sass` binary, adds the `bs-` prefix to CSS custom properties (`--gap` becomes `--bs-gap`) and replaces `main.css`.
3. It returns the URL with a `?v=` number taken from the file's date, so browsers load the new version.

When debug is off, it only returns the URL of the existing `main.css`.

## Where the Sass binary is

It isn't in the repository. `.ddev/web-build/Dockerfile.sass` downloads it when DDEV builds the web container, and it is available there as `/usr/local/bin/sass`.

- Check it: `ddev exec sass --version`
- Update it: change `DART_SASS_VERSION` in that file, then run `ddev restart`

## Production

The production server doesn't need Sass. It serves the committed `main.css`.

Turn debug off in `site/config-local.php` on the server. The file isn't in git, and `site/config.php` has debug on:

```php
$config->debug = false;
```

With debug on, the module may try to compile after a deploy (deployed files get new dates), fail to find `sass`, and pages show an error. If debug has to be on for a while, turn off compiling in the same file:

```php
$config->dartSass = ['enabled' => false];
```

To deploy a style change:

1. Edit the SCSS locally.
2. Load a page locally, so `main.css` is rebuilt.
3. Commit the SCSS and `main.css` together.
4. Deploy. Editing SCSS on the server has no effect.

## Troubleshooting

| Problem | Check |
| --- | --- |
| Error page after saving SCSS | The Sass error is on the page and in `site/assets/logs/dart-sass.txt`. `main.css` stays as it was |
| `'sass' not found` locally | Run `ddev restart` to rebuild the container |
| `'sass' not found` in production | Debug is on; see [Production](#production) |
| Change doesn't show in production | `main.css` wasn't rebuilt or committed with the SCSS |
| A Bootstrap class has no styles | Its `@use` line in `main.scss` may be commented out |

Module settings (output style, source maps, extra watched folders) and updating Bootstrap: `site/modules/DartSass/API.md`.
