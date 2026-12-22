# Menus

Menus are pages under `/system/menus/`, managed by the [Website module](website-module.md). Each menu is a `menu` page; its items are nested `menu-item` pages.

```
/system/menus/            collection
  main/                   menu        Main Menu   → global/navbar
    home/                 menu-item
    about/                menu-item
      team/               menu-item   (nested: a dropdown in the navbar)
  footer/                 menu        Footer Menu → global/footer
```

## Managing menus (editors)

Editors manage menu items in **Website → Menu Manager** in the admin (permission `website-menus`):

- One tab per menu.
- Drag and drop to sort items and to nest them under other items.
- Add and edit items in a modal: title, link type, linked page or URL, open in new tab.
- Show/hide and delete per item.

Each item has a **link type**:

| Link type | Fields | `href()` returns |
| --- | --- | --- |
| Page (`Website::linkPage`) | `link_page` | The linked page's URL |
| External (`Website::linkExternal`) | `link_url` | The URL as entered |

`new_tab` opens the link in a new tab.

**Menus themselves** (not their items) are created, renamed and deleted by developers, not editors. There is no "new menu" button on purpose, because code finds menus by name.

## Rendering a menu

Get a menu by name with `$website->menu($name)`. It returns the `menu` page, or a `NullPage` when it doesn't exist, so check `->id`:

```php
<?php $menu = $website->menu('main'); ?>
<?php if ($menu->id): ?>
	<ul>
		<?php foreach ($menu->children() as $item): ?>
			<?php if (!$item instanceof MenuItemPage || $item->href() === '') continue; ?>
			<li>
				<a href="<?= $item->href() ?>"<?= $item->targetAttr() ?><?= $item->isActive($page) ? ' class="active"' : '' ?>>
					<?= $item->label() ?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>
```

`children()` returns only items that are published and not hidden, so the Menu Manager's show/hide works without extra code.

### MenuItemPage methods

Menu items are `MenuItemPage` objects (`site/modules/Website/classes/MenuItemPage.php`):

| Method | Returns |
| --- | --- |
| `href()` | The link URL, or `''` when the linked page is missing or not viewable. Skip such items, unless they have children. |
| `label()` | The title, entity-encoded and ready to output |
| `targetAttr()` | ` target='_blank' rel='noopener'` when `new_tab` is on, otherwise `''` |
| `linkType()` | `Website::linkPage` or `Website::linkExternal` |
| `isActive($page)` | `true` when the item or one of its sub-items links to `$page` or one of its parents |

For `aria-current="page"`, compare the linked page with the current one: `$item->linkType() === Website::linkPage && $item->getUnformatted('link_page')?->id === $page->id`.

### Nested items

Items can be nested to any depth. How deep a menu goes is up to the component:

- `global/navbar` renders top-level items as links, items with children as dropdowns and deeper levels as submenus. An item with children and a link of its own gets its link repeated as the first dropdown entry.
- `global/footer` renders top-level items only. An item without a link of its own is replaced by its children.

Both pick the menu through a `menu` prop (`'main'` and `'footer'` by default), so the same component can render another menu: `component('global/footer', ['menu' => 'legal'])`.

## Adding a menu (developers)

1. Add it to the `$examples` array in `site/modules/Website/migrations/afterData.php`, with optional example items. Examples are added once per menu; a menu an editor empties stays empty.
2. Run the migrations.
3. Render it with `$website->menu('<name>')` in a component.

## Adding a field to menu items

1. Create the field as a migration and add it to `migrations/templates/menu-item.php` (see the `processwire-migrations` skill).
2. Add its input to the Menu Manager's item form (`views/menu-manager/item-form.php`), and read and validate it in `ProcessMenuManager::saveItem()`.
3. If output needs logic, add an accessor to `MenuItemPage` and a `@property` line to its doc block.
