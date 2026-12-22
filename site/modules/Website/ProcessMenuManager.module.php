<?php namespace ProcessWire;

/**
 * ProcessMenuManager
 *
 * Website → Menu Manager, in the style of WordPress' menu editor: one tab per menu
 * (/system/menus/*, ?tab=<menu name>), each a nested list of its items. Drag and drop to sort and nest (items
 * hold items: submenus, dropdowns); add and edit items in a modal.
 *
 * Markup: views/menu-manager/*.php (rendered with $files->render()), plus
 * views/menu-manager/menu-manager.js and .css.
 * UI: UIkit (loaded by AdminThemeUikit: modal, buttons, labels, forms), htmx
 * (assets/htmx.min.js) for server-rendered updates, SortableJS (assets/Sortable.min.js)
 * for nested drag and drop.
 *
 * Endpoints (URL segments):
 * - item/   GET ?id= or ?parent= → item form (modal); POST → save, returns the menu region
 * - save/   POST action=sort|toggle|trash → menu region
 * - clear-cache/ POST → clears the page cache (only with WebsiteCache installed)
 *
 * Menus themselves are created, renamed and deleted by developers in the page tree
 * (System → Menus); this screen manages their items.
 *
 * One modal (#MenuManagerModal) is in the page; htmx loads each form into it. htmx
 * requests carry X-Requested-With, so $config->ajax is true and the admin theme outputs
 * only what the execute method returns.
 *
 * Copyright 2026 by Ivan Milincic
 *
 */
class ProcessMenuManager extends Process implements Module {

	public static function getModuleInfo(): array {
		return [
			'title' => 'Menu Manager',
			'version' => 4,
			'summary' => 'Manage website menus: drag and drop, nested items, modal editing',
			'author' => 'Ivan Milincic',
			'icon' => 'bars',
			'requires' => ['Website', 'ProcessWebsite'],
			// created by migrations/permissions/website-menus.php
			'permission' => 'website-menus',
			'page' => [
				'name' => 'menus',
				'parent' => 'website',
				'title' => 'Menu Manager',
			],
			'useNavJSON' => true,
		];
	}

	/** Max pages offered in the "Link to page" select */
	const maxPageOptions = 1000;

	public function init(): void {
		parent::init();
		$config = $this->wire()->config;
		$url = $config->urls('Website');
		$this->wire()->modules->get('JqueryWireTabs'); // tab styles (tabs are links: ?tab=name)
		$config->scripts->add($config->versionUrl($url . 'assets/htmx.min.js', true));
		$config->scripts->add($config->versionUrl($url . 'assets/Sortable.min.js', true));
		$config->scripts->add($config->versionUrl($url . 'views/menu-manager/menu-manager.js', true));
		$config->styles->add($config->versionUrl($url . 'views/menu-manager/menu-manager.css', true));
	}

	// ─── Rendering helpers (also used by the views) ──────────────────────

	/**
	 * Render views/menu-manager/{name}.php
	 *
	 */
	public function view(string $name, array $vars = []): string {
		$vars['mm'] = $this;
		return $this->wire()->files->render(__DIR__ . "/views/menu-manager/$name.php", $vars);
	}

	/** URL of an endpoint of this process, e.g. url('item', ['id' => 5]) */
	public function url(string $segment = '', array $query = []): string {
		$url = $this->wire()->page->url . ($segment !== '' ? "$segment/" : '');
		return $query ? $url . '?' . http_build_query($query) : $url;
	}

	/** Hidden CSRF input for forms in the modal (it lives outside #MenuManager) */
	public function csrfInput(): string {
		$csrf = $this->wire()->session->CSRF;
		return "<input type='hidden' name='{$csrf->getTokenName()}' value='{$csrf->getTokenValue()}'>";
	}

	/** hx-vals JSON (entity-encoded) */
	public function hxVals(array $vals): string {
		return $this->wire()->sanitizer->entities(json_encode($vals));
	}

	/**
	 * A menu's region: toolbar and nested item list
	 *
	 */
	public function renderMenu(Page $menu): string {
		return $this->view('menu', ['menu' => $menu]);
	}

	/**
	 * Show a UIkit notification after this htmx response (HX-Trigger, see menu-manager.js)
	 *
	 * @param string $message
	 * @param string $status success|danger|warning|primary
	 * @param array $more More events for the same header, e.g. ['mmClose' => true]
	 *
	 */
	protected function notify(string $message, string $status = 'success', array $more = []): void {
		$events = array_merge(['mmNotify' => ['message' => $message, 'status' => $status]], $more);
		header('HX-Trigger: ' . json_encode($events)); // non-ASCII is escaped (\uXXXX)
	}

	/**
	 * Nested list of the parent's items (always rendered, so empty lists accept drops)
	 *
	 */
	public function renderList(Page $parent, int $depth = 0): string {
		return $this->view('list', [
			'parent' => $parent,
			'items' => $parent->children('template=' . Website::template_menu_item . ', include=unpublished'),
			'depth' => $depth,
		]);
	}

	// ─── Main screen ─────────────────────────────────────────────────────

	public function ___execute(): string {
		$menus = $this->menus();
		if (!$menus->id) {
			$this->error($this->_('The menus collection does not exist. Run the migrations (Modules → Refresh).'));
			return '';
		}

		// active tab: ?tab=<menu name>, else the first menu
		$list = $menus->children('template=' . Website::template_menu . ', include=unpublished');
		$tab = $this->wire()->input->get->pageName('tab');
		$active = ($tab !== '' ? $list->get("name=$tab") : null) ?: $list->first();
		if ($tab !== '' && (!$active || $active->name !== $tab)) {
			$this->warning(sprintf($this->_('There is no menu “%s”.'), $tab));
		}
		if ($active) $this->breadcrumb($this->url(), $this->_('Menu Manager'));
		if ($active) $this->headline(sprintf($this->_('Menu Manager: %s'), $active->title ?: $active->name));

		$csrf = $this->wire()->session->CSRF;
		return $this->view('main', [
			'menus' => $list,
			'active' => $active,
			'tabs' => $this->tabSettings(),
			'vals' => $this->hxVals([$csrf->getTokenName() => $csrf->getTokenValue()]),
		]);
	}

	/**
	 * CSS classes of the admin theme's WireTabs, so the tab links look native
	 *
	 */
	protected function tabSettings(): array {
		$settings = (array) $this->wire()->config->get('JqueryWireTabs');
		return [
			'ul' => (string) ($settings['ulClass'] ?? 'WireTabs nav'),
			'ulAttrs' => (string) ($settings['ulAttrs'] ?? ''),
			'li' => (string) ($settings['liActiveClass'] ?? ''),
			'a' => (string) ($settings['aActiveClass'] ?? 'on'),
		];
	}

	/**
	 * Menus in the top navigation dropdown: each opens its tab
	 *
	 */
	public function ___executeNavJSON(array $options = []) {
		$menus = $this->menus();
		$items = [];
		if ($menus->id) {
			foreach ($menus->children('template=' . Website::template_menu) as $menu) {
				$items[] = ['id' => $menu->name, 'title' => $menu->title ?: $menu->name];
			}
		}
		$options['items'] = $items;
		$options['itemLabel'] = 'title';
		$options['edit'] = '?tab={id}';
		$options['add'] = '';
		$options['icon'] = 'bars';
		$options['sort'] = false;
		return parent::___executeNavJSON($options);
	}

	// ─── Item modal ──────────────────────────────────────────────────────

	/**
	 * GET: item form for ?id= (edit) or ?parent= (add, that parent preselected); POST: save it
	 *
	 * The form posts the menu id, the item id (edit) and the chosen parent_id.
	 *
	 */
	public function ___executeItem(): string {
		$input = $this->wire()->input;
		$post = $input->requestMethod('POST');
		$id = (int) ($post ? $input->post('id') : $input->get('id'));

		if ($id) {
			$item = $this->getItem($id);
			$menu = $this->menuOf($item);
			if (!$item->editable()) throw new WirePermissionException();
		} else {
			if ($post) {
				$menu = $this->getMenu((int) $input->post('menu'));
				$parent = $menu; // the chosen parent is validated in saveItem()
			} else {
				$parent = $this->resolveParent((int) $input->get('parent'));
				$menu = $parent->template->name === Website::template_menu ? $parent : $this->menuOf($parent);
			}
			if (!$parent->addable(Website::template_menu_item)) throw new WirePermissionException();
			$item = $this->wire()->pages->newPage(['template' => Website::template_menu_item, 'parent' => $parent]);
		}

		/** @var MenuItemPage $item */
		$values = [
			'parent_id' => (int) $item->parent->id,
			'title' => (string) $item->getUnformatted('title'),
			'link_type' => (int) ($item->getUnformatted('link_type')->id ?? 0),
			'link_page' => (int) ($item->getUnformatted('link_page')->id ?? 0),
			'link_url' => (string) $item->getUnformatted('link_url'),
			'new_tab' => (int) $item->getUnformatted('new_tab'),
		];
		$linkTypes = $this->website()->options('link-type');
		if (!$values['link_type'] && $linkTypes->count()) {
			$values['link_type'] = (int) $linkTypes->get('key=' . Website::linkPage)->id;
		}

		$errors = [];
		if ($post) {
			$errors = $this->saveItem($item, $values, $linkTypes, $menu);
			if (!$errors) {
				header('HX-Retarget: #MenuManagerMenu' . $menu->id);
				header('HX-Reswap: outerHTML');
				$message = $id ? $this->_('Saved “%s”') : $this->_('Added “%s”');
				$this->notify(sprintf($message, $item->title), 'success', ['mmClose' => true]);
				$this->wire()->pages->uncacheAll();
				return $this->renderMenu($this->getMenu($menu->id));
			}
			$this->notify(isset($errors['form']) ? $errors['form'] : $this->_('Please check the marked fields.'), 'danger');
		}

		return $this->view('item-form', [
			'item' => $item,
			'menu' => $menu,
			'values' => $values,
			'linkTypes' => $linkTypes,
			'parentOptions' => $this->parentOptions($menu, $item),
			'pageOptions' => $this->pageOptions(),
			'errors' => $errors,
		]);
	}

	/**
	 * Validate posted values into $values and save the item
	 *
	 * @return array Errors by field name ('form' for the whole form); empty when saved
	 *
	 */
	protected function saveItem(Page $item, array &$values, PageArray $linkTypes, Page $menu): array {
		$input = $this->wire()->input;
		$sanitizer = $this->wire()->sanitizer;
		$errors = [];
		try {
			$this->wire()->session->CSRF->validate();
		} catch (WireCSRFException $e) {
			return ['form' => $this->_('The form expired. Reload the page and try again.')];
		}

		$values['parent_id'] = (int) $input->post('parent_id');
		$values['title'] = trim($sanitizer->text($input->post('title')));
		$values['link_type'] = (int) $input->post('link_type');
		$values['link_page'] = (int) $input->post('link_page');
		$values['link_url'] = trim((string) $input->post('link_url'));
		$values['new_tab'] = $input->post('new_tab') ? 1 : 0;

		// parent: the menu or one of its items, never the item itself or one of its sub items
		$parent = null;
		if (!isset($this->parentOptions($menu, $item)[$values['parent_id']])) {
			$errors['parent_id'] = $this->_('Choose where the item goes.');
		} else {
			$parent = $values['parent_id'] === $menu->id ? $menu : $this->wire()->pages->get($values['parent_id']);
			$moving = !$item->id || (int) $item->parent_id !== $parent->id;
			if ($moving && !$parent->addable(Website::template_menu_item)) {
				$errors['parent_id'] = $this->_('You may not add items there.');
			} else if ($moving && $item->id && !$item->moveable($parent)) {
				$errors['parent_id'] = $this->_('You may not move this item.');
			}
		}

		if ($values['title'] === '') $errors['title'] = $this->_('Enter a title.');
		$type = $linkTypes->get('id=' . $values['link_type']);
		if (!$type || !$type->id) {
			$errors['link_type'] = $this->_('Choose a link type.');
			$type = null;
		}

		$linkPage = null;
		$url = '';
		if ($type && $type->getUnformatted('key') === Website::linkExternal) {
			$url = $sanitizer->url($values['link_url'], ['allowRelative' => true, 'allowIDN' => true]);
			if ($url === '') $errors['link_url'] = $this->_('Enter a URL, e.g. https://example.com/ or /contact/.');
		} else if ($type) {
			$linkPage = $values['link_page'] ? $this->wire()->pages->get($values['link_page']) : null;
			if (!$linkPage || !$linkPage->id || $linkPage->isTrash()) $errors['link_page'] = $this->_('Choose a page to link to.');
		}
		if ($errors) return $errors;

		$item->of(false);
		if ((int) $item->parent_id !== $parent->id || !$item->id) {
			// new or moved: last item of the chosen parent
			$item->parent = $parent;
			if ($item->id) $item->sort = $parent->numChildren(false);
		}
		$item->title = $values['title'];
		$item->link_type = $type;
		$item->link_page = $linkPage;
		$item->link_url = $url;
		$item->new_tab = $values['new_tab'];
		$item->save();
		return [];
	}

	/**
	 * Parents an item may have: [id => label], the menu (top level) first, then its items
	 * indented by depth. The item itself and its sub items are left out.
	 *
	 */
	protected function parentOptions(Page $menu, Page $item): array {
		$options = [$menu->id => sprintf($this->_('%s (top level)'), $menu->title ?: $menu->name)];
		$add = function (Page $parent, int $depth) use (&$add, &$options, $item): void {
			foreach ($parent->children('template=' . Website::template_menu_item . ', include=unpublished') as $child) {
				if ($item->id && $child->id === $item->id) continue; // not into itself
				$options[$child->id] = str_repeat('— ', $depth) . ($child->getUnformatted('title') ?: $child->name);
				$add($child, $depth + 1);
			}
		};
		$add($menu, 1);
		return $options;
	}

	/**
	 * A menu, or an item of a menu, by id (for "add item" under it)
	 *
	 */
	protected function resolveParent(int $id): Page {
		$page = $id ? $this->wire()->pages->get($id) : null;
		if ($page && $page->id && $page->template->name === Website::template_menu) return $this->getMenu($id);
		return $this->getItem($id);
	}

	/**
	 * Pages for the "Link to page" select: [id => label indented by depth]
	 *
	 */
	protected function pageOptions(): array {
		$options = [];
		$exclude = $this->website()->systemPage()->id;
		$add = function (Page $page, int $depth) use (&$add, &$options, $exclude): void {
			if (count($options) >= self::maxPageOptions) return;
			$options[$page->id] = str_repeat('— ', $depth) . ($page->getUnformatted('title') ?: $page->name);
			$children = $page->children('include=hidden, template!=admin' . ($exclude ? ", id!=$exclude" : ''));
			foreach ($children as $child) $add($child, $depth + 1);
		};
		$add($this->wire()->pages->get(1), 0);
		return $options;
	}

	// ─── List actions: sort, toggle, trash ───────────────────────────────

	/**
	 * POST action=sort|toggle|trash; returns the menu region with a status message
	 *
	 */
	public function ___executeSave(): string {
		$input = $this->wire()->input;
		if (!$input->requestMethod('POST')) throw new Wire404Exception();
		$menu = $this->getMenu((int) $input->post('menu'));
		try {
			$this->wire()->session->CSRF->validate();
			$action = $input->post->name('action');
			if ($action === 'sort') {
				$tree = json_decode((string) $input->post('tree'), true);
				if (!is_array($tree)) throw new WireException('Invalid tree');
				$allowed = $this->menuItemIds($menu);
				$this->saveTree($menu, $tree, $allowed);
				$message = $this->_('Menu order saved');
			} else if ($action === 'toggle') {
				$item = $this->getItem((int) $input->post('id'), $menu);
				if (!$item->publishable()) throw new WirePermissionException($this->_('You may not change this item'));
				if ($item->isUnpublished()) {
					$item->removeStatus(Page::statusUnpublished);
					$message = sprintf($this->_('“%s” is visible'), $item->title);
				} else {
					$item->addStatus(Page::statusUnpublished);
					$message = sprintf($this->_('“%s” is hidden'), $item->title);
				}
				$item->save();
			} else if ($action === 'trash') {
				$item = $this->getItem((int) $input->post('id'), $menu);
				if (!$item->trashable()) throw new WirePermissionException($this->_('You may not delete this item'));
				$message = sprintf($this->_('Moved “%s” to the trash'), $item->title);
				$this->wire()->pages->trash($item);
			} else {
				throw new WireException('Unknown action');
			}
			$this->notify($message);
		} catch (\Throwable $e) {
			$this->notify(sprintf($this->_('Not saved: %s'), $e->getMessage()), 'danger');
		}
		// always the current state: after an error this undoes a failed drag in the browser
		$this->wire()->pages->uncacheAll();
		return $this->renderMenu($this->getMenu($menu->id));
	}

	/**
	 * POST: clear the page cache. Menus are part of every page, so that means all pages
	 *
	 */
	public function ___executeClearCache(): string {
		if (!$this->wire()->input->requestMethod('POST') || !$this->hasCache()) throw new Wire404Exception();
		try {
			$this->wire()->session->CSRF->validate();
			$this->wire()->modules->get('WebsiteCache')->clearAll();
			$this->notify($this->_('Cache cleared'));
		} catch (WireCSRFException $e) {
			$this->notify($this->_('The page expired. Reload it and try again.'), 'danger');
		}
		return '';
	}

	/** Is the page cache (WebsiteCache) installed? */
	public function hasCache(): bool {
		return $this->wire()->modules->isInstalled('WebsiteCache');
	}

	/**
	 * Apply parents and order from a tree [{id, children: [...]}, ...]
	 *
	 * @param Page $parent Menu or item the nodes belong to
	 * @param array $nodes
	 * @param array $allowed Item ids of this menu [id => true]; each id may appear once
	 *
	 */
	protected function saveTree(Page $parent, array $nodes, array &$allowed): void {
		$sort = 0;
		foreach ($nodes as $node) {
			$id = (int) ($node['id'] ?? 0);
			if (!isset($allowed[$id])) throw new WireException("Item $id is not in this menu");
			unset($allowed[$id]);
			$item = $this->wire()->pages->get($id);
			$moved = $item->parent_id !== $parent->id;
			if ($moved || (int) $item->sort !== $sort) {
				if (!$item->sortable() || ($moved && !$item->moveable($parent))) {
					throw new WirePermissionException(sprintf($this->_('You may not move “%s”'), $item->title));
				}
				$item->parent = $parent;
				$item->sort = $sort;
				$item->save(['quiet' => !$moved]);
			}
			$sort++;
			$this->saveTree($item, (array) ($node['children'] ?? []), $allowed);
		}
	}

	/** Ids of all items in the menu, as [id => true] */
	protected function menuItemIds(Page $menu): array {
		$ids = $this->wire()->pages->findIDs("has_parent=$menu->id, template=" . Website::template_menu_item . ', include=all');
		return array_fill_keys($ids, true);
	}

	// ─── Lookups ─────────────────────────────────────────────────────────

	protected function website(): Website {
		return $this->wire()->modules->get('Website');
	}

	protected function menus(): Page {
		return $this->website()->menus();
	}

	protected function getMenu(int $id): Page {
		$menus = $this->menus();
		$menu = $id && $menus->id ? $this->wire()->pages->get($id) : null;
		if (!$menu || !$menu->id || $menu->template->name !== Website::template_menu || $menu->parent_id !== $menus->id) {
			throw new Wire404Exception($this->_('Menu not found'));
		}
		return $menu;
	}

	/**
	 * A menu item, of the given menu if one is given
	 *
	 */
	protected function getItem(int $id, ?Page $menu = null): Page {
		$item = $id ? $this->wire()->pages->get($id) : null;
		$ok = $item && $item->id && $item->template->name === Website::template_menu_item;
		if ($ok) $ok = $menu ? $item->parents->has($menu) : $this->menuOf($item)->id > 0;
		if (!$ok) throw new Wire404Exception($this->_('Menu item not found'));
		return $item;
	}

	/** The menu an item belongs to, or a NullPage */
	protected function menuOf(Page $item): Page {
		$menus = $this->menus();
		$menu = $item->parents('template=' . Website::template_menu)->last();
		if (!$menu || !$menu->id || $menu->parent_id !== $menus->id) return $this->wire()->pages->newNullPage();
		return $menu;
	}
}
