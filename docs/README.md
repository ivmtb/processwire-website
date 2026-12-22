# Site documentation

How the front end of this ProcessWire site is put together. ProcessWire's own documentation is at <https://processwire.com/docs/>; these pages cover only what is specific to this project.

| Doc | Covers |
| --- | --- |
| [Setup](setup.md) | Starting a new project with `setup.sh`, updating the starter database |
| [Package](package.md) | Installing the finished site on a client's server with `package.sh` and `install.php` |
| [Markup regions](markup-regions.md) | How template files fill the layout: region ids, `pw-*` attributes |
| [Layouts](layouts.md) | Page frames in `site/templates/layouts/` and picking one with `$page->layout` |
| [Components](components.md) | `component()`, the `global/`, `ui/`, `elements/` and page folders, how to write one |
| [Assets](assets.md) | SCSS, compiled CSS, JavaScript, images and self-hosted fonts |
| [Styles](styles.md) | Changing colors and fonts, how SCSS is compiled with Dart Sass, deploying styles to production |
| [Actions](actions.md) | Form handlers and endpoints at `/actions/{name}/` |
| [Menus](menus.md) | Managing menus in the admin and rendering them on the front end |
| [Page cache](cache.md) | Serving pages as static files, what clears them, the `.htaccess` block |
| [Website module](website-module.md) | System page, site settings, option lists, generic templates, the actions router, the XML sitemap |

## How a page is rendered

```
request
  └─ site/templates/_init.php          prepended: loads _func.php, sets $home
  └─ site/templates/<template>.php     sets $page->layout, outputs regions (<main id="content">…)
  └─ site/templates/_main.php          appended: includes layouts/<layout>.php
       └─ layouts/default.php          the HTML document, with navbar and footer components
  └─ markup regions                    template output is merged into the layout
```

The settings behind this are in `site/config.php`: `useMarkupRegions`, `prependTemplateFile = '_init.php'` and `appendTemplateFile = '_main.php'`.

## Folder map

```
site/
├── config.php
├── classes/                  custom page classes (HomePage, BasicPagePage, ...)
├── modules/Website/          Website module: settings, menus, options, actions router
└── templates/
    ├── _init.php  _main.php  _func.php
    ├── <template>.php        one file per ProcessWire template
    ├── layouts/              page frames
    ├── components/           global/  ui/  elements/  <page>/
    ├── actions/              endpoints at /actions/{name}/
    ├── assets/               scss/  css/  js/  images/  fonts/
    └── lib/                  third-party libraries (Bootstrap, Submito)
```

## For AI agents

The same rules are kept as skills in `.agents/skills/` (symlinked into `.claude/skills/`): `processwire-frontend`, `processwire-actions`, `processwire-website`, `processwire-dart-sass` and `processwire-migrations`. When a convention changes, update both the doc and the skill.
