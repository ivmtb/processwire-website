<?php namespace ProcessWire;

/**
 * Website
 *
 * Site-wide settings and a hidden system page for content that is not shown on the
 * front end (site options, and later menu items and similar).
 *
 * Schema lives in migrations/ (MigrationHelper + RockMigrations).
 *
 * API: `$website` (or `wire('website')`)
 *
 * ~~~~~
 * $website->systemPage();         // the system page
 * $website->setting(Website::field_site_name); // a field value of the system page
 * $website->menu('main');         // a menu page (children: MenuItemPage)
 * $website->options('link-type');  // option records (key, value) of an option list
 * ~~~~~
 *
 * Actions: a request to /actions/{name}/ runs /site/templates/actions/{name}.php, for form
 * submissions, webhooks and other endpoints that need no page (see executeAction()).
 *
 * Sitemap: /sitemap.xml lists the public pages in all languages (see WebsiteSitemap).
 *
 * Copyright 2026 by Ivan Milincic
 *
 */
class Website extends WireData implements Module {

	/** Name of the system page and its template */
	const systemName = 'system';

	/** Generic folder template and key/value record template (migrations/templates/) */
	const template_collection = 'collection';
	const template_record = 'record';

	/** Contact page template (migrations/templates/), used by one page only */
	const template_contact = 'contact';

	/** Menus (migrations/templates/), the "menus" collection under the system page */
	const template_menu = 'menu';
	const template_menu_item = 'menu-item';
	const menusName = 'menus';

	/** "options" collection under the system page: one collection of records per option list */
	const optionsName = 'options';

	/** Keys of the link type records (/system/options/link-type/) */
	const linkPage = 'page';
	const linkExternal = 'external';

	/** Fields (migrations/fields/) */
	const field_site_name = 'site_name';
	const field_logo = 'logo';
	const field_key = 'key';
	const field_value = 'value';
	const field_link_type = 'link_type';
	const field_link_page = 'link_page';
	const field_link_url = 'link_url';
	const field_new_tab = 'new_tab';
	const field_seo = 'seo';

	/** URL prefix of actions, and their folder in /site/templates/ */
	const actionsName = 'actions';

	/** Permission for the Website admin menu (migrations/permissions/) */
	const permission = 'website-settings';

	protected ?Page $systemPage = null;

	public static function getModuleInfo(): array {
		return [
			'title' => 'Website',
			'version' => 1,
			'summary' => 'Site settings and a hidden system page for non-front-end content',
			'author' => 'Ivan Milincic',
			'icon' => 'globe',
			'singular' => true,
			'autoload' => true,
			'requires' => ['ProcessWire>=3.0.200', 'PHP>=8.2', 'RockMigrations', 'MigrationHelper'],
			'installs' => ['ProcessWebsite', 'ProcessMenuManager'],
		];
	}

	public function init(): void {
		$this->wire('website', $this);
		// page classes of this module's templates (MenuItemPage), and WebsiteSitemap
		$this->wire()->classLoader->addNamespace('ProcessWire', __DIR__ . '/classes/');
	}

	public function ready(): void {
		$this->addHook('/' . self::actionsName . '/{action}/?', $this, 'executeAction');
		$this->addHook('/sitemap.xml', $this, 'hookSitemap');
		$this->addHookAfter('Pages::added, Pages::moved, Pages::sorted', $this, 'hookKeepSystemPageLast');
	}

	/**
	 * Keep the system page last when a child of the homepage is added, moved or sorted
	 *
	 * @param HookEvent $event Pages::added($page), Pages::moved($page), Pages::sorted($page, $children)
	 *
	 */
	protected function hookKeepSystemPageLast(HookEvent $event): void {
		$page = $event->arguments(0);
		if (!$page instanceof Page) return;
		$rootId = $this->wire()->config->rootPageID;
		if ($page->parent_id !== $rootId && $page->id !== $rootId) return;
		if (!$this->sortSystemPage() || $page->id === $rootId) return;

		// a new page isn't in the page cache yet: without this, saving it again in the same
		// request would write its old sort value back
		$query = $this->wire()->database->prepare('SELECT sort FROM pages WHERE id=:id');
		$query->bindValue(':id', $page->id, \PDO::PARAM_INT);
		$query->execute();
		$page->setQuietly('sort', (int) $query->fetchColumn());
		$page->untrackChange('sort');
	}

	/**
	 * Move the system page behind all other pages under the homepage, directly before the
	 * admin page and the trash
	 *
	 * The other pages keep their order. Does nothing when the order is right already, or when
	 * the homepage's children aren't sorted manually.
	 *
	 * @return int Number of pages whose sort value changed
	 *
	 */
	public function sortSystemPage(): int {
		$config = $this->wire()->config;
		$database = $this->wire()->database;
		$pages = $this->wire()->pages;
		$home = $pages->get($config->rootPageID);
		$system = $this->systemPage();
		if (!$system->id || $system->parent_id !== $home->id || $home->sortfield() !== 'sort') return 0;

		$query = $database->prepare('SELECT id, sort FROM pages WHERE parent_id=:parent_id ORDER BY sort, id');
		$query->bindValue(':parent_id', $home->id, \PDO::PARAM_INT);
		$query->execute();
		$sorts = array_map('intval', $query->fetchAll(\PDO::FETCH_KEY_PAIR));

		$last = [$system->id, $config->adminRootPageID, $config->trashPageID];
		$order = array_keys($sorts);
		$sorted = array_merge(array_diff($order, $last), array_intersect($last, $order));
		if ($sorted === $order && count(array_unique($sorts)) === count($sorts)) return 0;

		$changed = 0;
		$query = $database->prepare('UPDATE pages SET sort=:sort WHERE id=:id');
		foreach ($sorted as $sort => $id) {
			if ($sorts[$id] === $sort) continue;
			$query->bindValue(':sort', $sort, \PDO::PARAM_INT);
			$query->bindValue(':id', $id, \PDO::PARAM_INT);
			$query->execute();
			$changed++;
		}

		// updates the sort value of pages in memory; calls the hook again, which finds nothing to do
		if ($changed) $pages->sorted($home, true, $changed);
		return $changed;
	}

	/**
	 * Run an action: /actions/{name}/ runs /site/templates/actions/{name}.php
	 *
	 * Names are lowercase letters, digits and dashes, so files that start with an
	 * underscore (e.g. actions/_helpers.php) can hold shared code but can't be requested.
	 *
	 * The action file gets all API variables ($input, $sanitizer, $session, ...), the
	 * functions in _func.php, and $event (the HookEvent). What it returns decides the response:
	 *
	 * - array: sent as JSON
	 * - Page: that page is rendered
	 * - string: sent as is
	 * - false: 404
	 * - nothing: whatever the file output (or a redirect it made) is the response
	 *
	 * @param HookEvent $event URL hook event, with the action name in arguments('action')
	 * @return array|string|bool|Page
	 *
	 */
	public function executeAction(HookEvent $event): mixed {
		$name = (string) $event->arguments('action');
		if (!preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $name)) return false;

		$templates = $this->wire()->config->paths->templates;
		$file = $templates . self::actionsName . "/$name.php";
		if (!is_file($file)) return false;

		include_once($templates . '_func.php');

		$result = (static function(string $__file, HookEvent $event) {
			extract($event->wire('all')->getArray());
			return include($__file);
		})($file, $event);

		// include() returns 1 when the file has no return statement
		if ($result === 1 || $result === null) return true;
		return $result;
	}

	/**
	 * Output /sitemap.xml
	 *
	 */
	protected function hookSitemap(HookEvent $event): string {
		/** @var WebsiteSitemap $sitemap */
		$sitemap = $this->wire(new WebsiteSitemap());
		header('Content-Type: application/xml; charset=utf-8');
		return $sitemap->render();
	}

	/**
	 * The system page (template "system"), or a NullPage when it does not exist yet
	 *
	 */
	public function systemPage(): Page {
		if ($this->systemPage !== null && $this->systemPage->id) return $this->systemPage;
		$page = $this->wire()->pages->get('template=' . self::systemName . ', include=all');
		if ($page->id) $this->systemPage = $page;
		return $page;
	}

	/**
	 * A field value of the system page (formatted), or null
	 *
	 * @param string $name Field name, e.g. 'site_name' or 'logo'
	 *
	 */
	public function setting(string $name): mixed {
		$page = $this->systemPage();
		if (!$page->id || !$page->template->hasField($name)) return null;
		return $page->get($name);
	}

	/**
	 * The "menus" collection under the system page, or a NullPage
	 *
	 */
	public function menus(): Page {
		$system = $this->systemPage();
		if (!$system->id) return $system;
		return $system->child('name=' . self::menusName . ', include=hidden');
	}

	/**
	 * A menu by name (e.g. 'main', 'footer'), or a NullPage
	 *
	 * Its children are the items (MenuItemPage); unpublished and hidden items are left out
	 * by children() as usual.
	 *
	 * @param string $name Page name of the menu
	 *
	 */
	public function menu(string $name): Page {
		$menus = $this->menus();
		if (!$menus->id) return $menus;
		$name = $this->wire()->sanitizer->pageName($name);
		return $menus->child('template=' . self::template_menu . ", name=$name, include=hidden");
	}

	/**
	 * The records of an option list under /system/options/ (e.g. 'link-type')
	 *
	 * Each record has a key (code) and a value (label). Page reference fields use one of
	 * these lists as their selectable pages.
	 *
	 * @param string $name Page name of the option list collection
	 *
	 */
	public function options(string $name): PageArray {
		$system = $this->systemPage();
		$list = $system->id ? $system->child('name=' . self::optionsName . ', include=all') : $system;
		if ($list->id) $list = $list->child('name=' . $this->wire()->sanitizer->pageName($name) . ', include=all');
		if (!$list->id) return $this->wire()->pages->newPageArray();
		return $list->children('template=' . self::template_record);
	}
}
