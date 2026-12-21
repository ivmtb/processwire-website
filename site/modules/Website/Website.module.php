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
 * Copyright 2026 by Ivan Milincic
 *
 */
class Website extends WireData implements Module {

	/** Name of the system page and its template */
	const systemName = 'system';

	/** Generic folder template and key/value record template (migrations/templates/) */
	const template_collection = 'collection';
	const template_record = 'record';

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
		// page classes of this module's templates (MenuItemPage)
		$this->wire()->classLoader->addNamespace('ProcessWire', __DIR__ . '/classes/');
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
