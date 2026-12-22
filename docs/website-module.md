# Website module

`site/modules/Website/` holds everything site-wide that isn't a front-end page: site settings, option lists, menus and key/value data. It also routes [actions](actions.md).

```
site/modules/Website/
├── Website.module.php          autoload module, API variable $website
├── ProcessWebsite.module.php   admin: Website menu and Settings
├── ProcessMenuManager.module.php  admin: Menu Manager
├── classes/MenuItemPage.php    page class for menu items
├── migrations/                 fields, templates, permissions, afterData.php
├── views/menu-manager/         Menu Manager markup, JS and CSS
└── assets/                     vendored htmx and SortableJS for the admin
```

## Page tree

```
/system/                    system      site settings (site_name, logo); hidden, not viewable
  options/                  collection  one collection per option list
    link-type/              collection  records: page | external
  menus/                    collection
    main/                   menu
    footer/                 menu
```

- None of these templates has a template file, so they're never viewable on the front end.
- `system`, `options`, `menus`, every option list and its records have **system status**: they can't be deleted, trashed, moved or renamed. Code finds them by name.
- The system page always stays last under the homepage, directly before Admin. A hook (`Website::sortSystemPage()`) restores that when a page under the homepage is added, moved or sorted.
- Menus and menu items are content and stay editable. See [Menus](menus.md).
- All of these pages are created in `migrations/afterData.php`. Their ids differ per environment, so never hard-code ids.

## API

`$website` in template files and components, or `wire('website')` elsewhere:

```php
$website->systemPage();                         // the /system/ page, or a NullPage before the first migration
$website->setting(Website::field_site_name);    // a formatted field value of the system page, or null
$website->setting(Website::field_logo);         // Pageimage or null
$website->options('link-type');                 // PageArray of records (key, value)
$website->menus();                              // /system/menus/
$website->menu('main');                         // a menu page, or a NullPage
```

Names used in code are constants on `Website`: `Website::field_site_name`, `Website::template_record`, `Website::linkPage`, ... Add a constant for every new name you use in PHP.

## Site settings

Editors change settings in **Website → Settings** (permission `website-settings`), which opens the system page in the page editor.

| Setting | Field | Used by |
| --- | --- | --- |
| Site name | `site_name` | navbar, footer, drawer title |
| Logo | `logo` | navbar |

To add a setting:

1. Add a field file in `migrations/fields/` (or reuse a field).
2. Add it to `fields` in `migrations/templates/system.php`.
3. Add a constant (`const field_email = 'email';`) and read it with `$website->setting(Website::field_email)`.

## SEO tab

The field `seo` (`migrations/fields/seo.php`) is a Fieldset (Page) shown as a tab in the page editor, with its own `title`, `summary` (labelled Description) and `image`. The `global/meta` component reads it and falls back to the page's own fields when a value is empty.

It's on the `home`, `basic-page` and `contact` templates. To add it to another template, add `'seo'` to `fields` in that template's file in `migrations/templates/`, listing the template's other fields first to keep their order.

## Contact page

The `contact` template (`title`, `summary`, `body`, `seo`) can be used by one page only (`noParents` is `-1`). `migrations/afterData.php` creates that page at `/contact/` when no page uses the template. Editors can rename or move it. `site/templates/contact.php` renders it with the `contact/form` component, which posts to the [contact-form action](actions.md); the message is sent to `$config->adminEmail`.

## Option lists

Option lists are the choices of page-reference "select" fields, such as `link_type` on menu items. Each list is a `collection` under `/system/options/` with `record` children (`key`, `value`).

- In code, compare record **keys**, never ids or labels: `$page->button_style->key === 'primary'`.
- Don't rename keys; code depends on them.
- To add a list, create it in `afterData.php` and create the field that selects from it. The `processwire-website` skill has the step-by-step recipe.

## Generic templates

| Template | Fields | Use |
| --- | --- | --- |
| `collection` | `title` | A container for records or menus, only under `system` or another `collection` |
| `record` | `key`, `value` | Small key/value data and option list entries |
| `menu` | `title` | A menu |
| `menu-item` | `title`, `link_type`, `new_tab`, `link_page`, `link_url` | A menu item, nestable |

Use records for small key/value data. Create a dedicated template only when pages need more fields than key and value.

## Actions router

The module also registers the `/actions/{name}/` URL hook and runs `site/templates/actions/{name}.php` (`Website::executeAction()`). See [Actions](actions.md).

## Admin

| Page | Process | Permission |
| --- | --- | --- |
| Website (top menu) | `ProcessWebsite` | `website-settings` |
| Website → Settings | `ProcessWebsite`, opens the system page | `website-settings` |
| Website → Menu Manager | `ProcessMenuManager` | `website-menus` |

New Website admin screens are added as child pages of `/admin/website/`.

## Changing the module's schema

Fields, templates and permissions are migrations in `migrations/` (MigrationHelper, names without a module prefix). Page setup goes in `afterData.php`, which must be idempotent: get or create by name, and never overwrite what editors changed. Run the migrations after a change:

```sh
ddev exec php site/modules/RockMigrations/migrate.php
```

See the `processwire-migrations` skill for details.
