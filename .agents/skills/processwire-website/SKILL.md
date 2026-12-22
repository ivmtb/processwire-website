---
name: processwire-website
description: The Website module (site/modules/Website): the hidden system page with site settings, generic collection/record pages, option lists for page-reference fields under /system/options/, and menus (menu, menu-item) under /system/menus/. Use when adding or reading a site setting (site name, logo), adding an option list or a page-reference field that selects from one, rendering or changing a menu, adding menu-item fields, storing key/value data, or deciding where non-front-end content goes.
---

# Website module: system page, options, menus

Module: `site/modules/Website/` (`Website` autoload + `ProcessWebsite` admin menu). Schema in
`migrations/` (MigrationHelper, names without prefix): use the `processwire-migrations` skill
for any schema change. Names used in code are constants on `Website` (`Website::field_logo`,
`Website::template_record`, …): add one for every new name you use in PHP.

## Page tree

```
/system/                    system      site settings (site_name, logo); hidden, not viewable
  options/                  collection  one collection per option list
    link-type/              collection  records: page | external   → field link_type
  menus/                    collection
    main/                   menu        Main Menu
      home/                 menu-item
    footer/                 menu        Footer Menu
```

- No template file for any of these templates: they are never viewable on the front end.
- **System status** (can't be deleted, trashed, moved or renamed): `system`, `options`,
  `menus`, every option list collection and its records. Use it for every page that code
  finds by name. Menus and menu items are content and stay editable.
- Admin: **Website** in the top menu (and its **Settings** item) opens the system page editor.
  Access: permission `website-settings` plus edit access to the system page.
- All these pages are created in `migrations/afterData.php`, idempotently. Never hardcode page
  ids: they differ per environment. Find pages by name through the API below.

- The module keeps `/system/` last under the homepage, directly before Admin
  (`Website::sortSystemPage()`, hooked to pages added, moved or sorted there).
- `/contact/` (template `contact`, one page only) is created in `afterData.php` when no page
  uses the template.

## API (`$website`, or `wire('website')`)

```php
$website->systemPage();                    // Page (NullPage before the first migration)
$website->setting('site_name');            // formatted field value of the system page, or null
$website->options('link-type');            // PageArray of records (key, value)
$website->menus();                         // /system/menus/
$website->menu('main');                    // a menu page, or NullPage
```

Menu output (items are `MenuItemPage`, `classes/MenuItemPage.php`):

```php
<?php foreach ($website->menu('main')->children() as $item): ?>
	<a href="<?= $item->href() ?>"<?= $item->targetAttr() ?><?= $item->isActive($page) ? ' aria-current="page"' : '' ?>><?= $item->label() ?></a>
	<?php if ($item->hasChildren()): /* nested items: $item->children() */ endif ?>
<?php endforeach ?>
```

- `href()`: linked page URL (type page) or `link_url` (type external); `''` when the page is
  missing or not viewable: skip such items.
- `label()` is entity-encoded; `targetAttr()` is ` target='_blank' rel='noopener'` or `''`.
- `linkType()` returns `Website::linkPage` or `Website::linkExternal`.
- `isActive($page)`: the item, or one of its sub-items, links to `$page` or one of its parents.

## Generic templates

| Template | Fields | Placement | Children |
|---|---|---|---|
| `collection` | `title` | under `system` or `collection` only | anything; named from `key`, else `title`, on first save |
| `record` | `key` (required), `value` (plain textarea, not entity-encoded) | under `collection` or `record` only | `record` |
| `menu` | `title` | under `collection` | `menu-item` |
| `menu-item` | `title`, `link_type`, `new_tab`, `link_page`, `link_url` | under `menu` or `menu-item` | `menu-item` |

- `record` has no title (`noGlobal`): the page list shows `key`, the page name comes from `key`
  on first save (renaming the key later doesn't rename the page).
- Use records for small key/value data and option lists; make a dedicated template only when
  pages need more fields than key/value.

## 1. Add a site setting

1. Add a field file in `site/modules/Website/migrations/fields/` (generic name: `email`,
   `phone`), or reuse an existing field.
2. Add it to `fields` in `migrations/templates/system.php` (context: `columnWidth`, labels).
3. Add a constant (`const field_email = 'email';`) and read it with
   `$website->setting(Website::field_email)`.

## 2. Add an option list (page-reference "select" field)

Every option list the site needs lives under `/system/options/`. Example `button-style`:

1. In `migrations/afterData.php`, in the Options section, create the collection and its records
   with the `$child()` helper and lock them, like `link-type`:

```php
$styles = $child($options, Website::template_collection, 'button-style', ['title' => 'Button style']);
$lock($styles);
foreach (['primary' => 'Primary', 'secondary' => 'Secondary'] as $key => $label) {
	$lock($child($styles, Website::template_record, $key, ['key' => $key, 'value' => $label]));
}
```

2. Field file `migrations/fields/button_style.php`: `'type' => 'page'`, `derefAsPage`
   `FieldtypePage::derefAsPageOrNullPage` (single) or `derefAsPageArray` (multiple),
   `'inputfield' => 'InputfieldRadios'` / `InputfieldSelect` / `InputfieldCheckboxes`,
   `'labelFieldName' => 'value'`. Don't put `parent_id` in the file.
3. In `afterData.php`, after the records exist, set what depends on their ids:

```php
$rm->setFieldData('button_style', [
	'parent_id' => $styles->id,
	'template_id' => wire()->templates->get(Website::template_record)->id,
	'defaultValue' => (string) $primaryRecord->id, // optional
]);
```

4. In code, compare record **keys**, never ids or labels: `$page->button_style->key === 'primary'`.
   Add constants for keys that code relies on (`Website::linkPage`).
5. `showIf`/`requiredIf` on another field that depends on an option need the record id: set them
   in `afterData.php` with template context, as for `link_page`/`link_url`:
   `$rm->setFieldData('link_url', ['showIf' => "link_type=$externalId"], 'menu-item');`

## 3. Menus

- Editors manage menu **items** in **Website → Menu Manager** (`ProcessMenuManager`, permission
  `website-menus`), WordPress-style: one tab per menu (`?tab=<menu name>`, links styled with the
  admin theme's WireTabs classes; only the active menu renders), a nested list of items, drag
  and drop to sort and nest, add/edit in a modal, show/hide and delete per row.
- **Menus themselves** are created, renamed and deleted by developers in the page tree
  (System → Menus, template `menu`); code finds them with `$website->menu($name)`. There is no
  "new menu" UI on purpose.
- Stack: **UIkit** (already loaded by AdminThemeUikit: modal, buttons, labels, forms),
  **htmx** (`assets/htmx.min.js`) and **SortableJS** (`assets/Sortable.min.js`), both vendored,
  plus vanilla JS. No jQuery UI widgets, no JS framework, no CDN.
- Markup lives in `views/menu-manager/` and is rendered with `$mm->view($name, $vars)`
  (`$files->render()`): `main.php` (tabs, modal shell), `menu.php` (one menu = the htmx
  region `#MenuManagerMenu{id}`), `list.php` (recursive nested list), `item-form.php` (modal
  form). JS/CSS: `views/menu-manager/menu-manager.js|css`. The Process class holds logic only.
- Endpoints: `item/` (GET `?id=`/`?parent=` → form into `#MenuManagerModalDialog`; POST → save;
  success retargets to the menu region with `HX-Retarget`/`HX-Reswap` and fires `mmClose`;
  errors return the form) and `save/` (POST `action` sort|toggle|trash → menu region with a
  status line, HTTP 200 also for errors).
  - CSRF: `hx-vals` on `#MenuManager` for list actions; forms in the modal carry a hidden
    token (`$mm->csrfInput()`), because UIkit moves the modal to `<body>`.
  - The JS adds `X-Requested-With`, so `$config->ajax` is true and the admin outputs only the
    fragment. New fragments are initialised with `htmx.onLoad()` (Sortable per list,
    group per menu so items can't move between menus).
  - Confirmations (`hx-confirm`) use `UIkit.modal.confirm()`.
- New menu-item fields: add the field (migrations), then add its input to `item-form.php`,
  read and validate it in `ProcessMenuManager::saveItem()`, and show it in `list.php` if
  useful. "Open in page editor" in the modal reaches every field.
- Styling: `menu-manager.css` uses the theme's CSS variables (`--pw-border-color`,
  `--pw-muted-color`, `--pw-main-color`, `--pw-inputs-background`, …) with fallbacks.
- Admin pages: `/admin/website/` (ProcessWebsite) with children `settings/` (ProcessWebsite,
  opens the system page) and `menus/` (ProcessMenuManager). New Website admin screens go there
  as child pages: once the parent has children, the top menu lists those, not a process `nav`.
- A menu the code needs by default (like `main`, `footer`) goes in the `$examples` array in
  `afterData.php`, with optional example items. Examples are added once per menu (module config
  `seeded`): an emptied menu stays empty.
- New menu-item fields: field file + `migrations/templates/menu-item.php`, an accessor in
  `MenuItemPage` if output needs logic, and a `@property` line in its docblock.

## 4. XML sitemap

- `/sitemap.xml` is output by `classes/WebsiteSitemap.php` (URL hook in `Website::ready()`): pages
  a guest can view, not hidden, with a template file; one entry per language with `hreflang`
  alternates. New templates are included automatically.
- Leave pages out (e.g. those set to `noindex` in `$page->metaTags`) with an after-hook on
  `WebsiteSitemap::includesPage` in `site/ready.php` that returns false.
- URLs and codes must match the hreflang tags in `components/global/meta.php`: change both.

## 5. Page cache

- Optional module `WebsiteCache.module.php`: saves guest pages as static files that Apache serves
  without PHP. Inactive in debug mode. Read `docs/cache.md` before changing it.
- `requestFile()` and the rules in `views/website-cache/htaccess.txt` must match. After changing
  the rules, update the same section in the root `.htaccess`.
- Output that differs per visitor (session, cookies) must not end up in a cached page: exclude the
  template, load it with htmx, or hook `WebsiteCache::isCacheable`.

## Rules

- Content that is not a front-end page (settings, options, menus, key/value data) goes under
  `/system/`, not under the home page's visible tree.
- Hook code in `afterData.php` must be idempotent: get-or-create by name, never overwrite what
  editors changed, `$page->setArray($data); $page->save();` for new pages (`setAndSave()` with
  an array fails on unsaved pages).
- Don't remove system status from pages, and don't rename option keys: code depends on them.
- Verify after a change: run `ddev exec php site/modules/RockMigrations/migrate.php`, then check
  the tree and `$website->options(...)` / `$website->menu(...)` in a `ddev exec php` script.
