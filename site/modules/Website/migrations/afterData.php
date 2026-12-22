<?php

namespace ProcessWire;

/**
 * Website: pages the schema needs, and settings that depend on their ids
 *
 * Created here, not in afterAssets.php, because the templates only have their fields
 * after the second pass. Everything is idempotent: it runs on every migration.
 *
 * System status: core refuses to delete or trash the page, or to change its name,
 * template or parent. Used for pages that code finds by name. Added explicitly because
 * createPage() doesn't save status on an existing page.
 *
 * /system/                 system page (settings)
 *   options/               collection: one collection per page-reference option list
 *     link-type/           records page | external (field link_type)
 *   menus/                 collection of menus
 *     main/, footer/       menus, with example items (and dropdowns) on first run
 * /contact/                the only page with the template contact
 */
$rm = rockmigrations();
$pages = wire()->pages;

$lock = static function ($page): void {
	if (!$page instanceof Page || !$page->id || $page->hasStatus(Page::statusSystem)) return;
	$page->addStatus(Page::statusSystem);
	$page->save(['quiet' => true]);
};

// get or create a child page by name (does not overwrite editors' changes)
$child = static function (Page $parent, string $template, string $name, array $data) use ($pages): Page {
	$page = $parent->child("name=$name, include=all");
	if ($page->id) return $page;
	$page = $pages->newPage(['template' => $template, 'parent' => $parent, 'name' => $name]);
	$page->setArray($data);
	$page->save();
	return $page;
};

// ─── System page ─────────────────────────────────────────────────────

$system = $rm->createPage(
	template: Website::systemName,
	parent: 1,
	name: Website::systemName,
	title: 'System',
	status: ['hidden'],
);
$lock($system);

// ─── Contact page ────────────────────────────────────────────────────

// Looked up by template, not by name: editors may rename, move or trash it
if (!$pages->get('template=' . Website::template_contact . ', include=all')->id) {
	$child($pages->get(1), Website::template_contact, 'contact', ['title' => 'Contact']);
}

// ─── Options ─────────────────────────────────────────────────────────

$options = $child($system, Website::template_collection, Website::optionsName, ['title' => 'Options']);
$lock($options);

$linkTypes = $child($options, Website::template_collection, 'link-type', ['title' => 'Link type']);
$lock($linkTypes);
$linkType = [];
foreach ([Website::linkPage => 'Page', Website::linkExternal => 'External'] as $key => $label) {
	$linkType[$key] = $child($linkTypes, Website::template_record, $key, ['key' => $key, 'value' => $label]);
	$lock($linkType[$key]);
}

$pageId = $linkType[Website::linkPage]->id;
$externalId = $linkType[Website::linkExternal]->id;
$rm->setFieldData(Website::field_link_type, [
	'parent_id' => $linkTypes->id,
	'template_id' => wire()->templates->get(Website::template_record)->id,
	'defaultValue' => (string) $pageId,
]);
$rm->setFieldData(Website::field_link_page, [
	'showIf' => Website::field_link_type . "=$pageId",
	'requiredIf' => Website::field_link_type . "=$pageId",
], Website::template_menu_item);
$rm->setFieldData(Website::field_link_url, [
	'showIf' => Website::field_link_type . "=$externalId",
	'requiredIf' => Website::field_link_type . "=$externalId",
], Website::template_menu_item);

// ─── Menus ───────────────────────────────────────────────────────────

$menus = $child($system, Website::template_collection, Website::menusName, ['title' => 'Menus']);
$lock($menus);

// Example items: [title, link type, page id, url, new tab, sub items]. Added once per menu
// (module config "seeded"), so an emptied menu stays empty. "submenus:{menu}" adds the sub
// items once to menus seeded before sub items existed, under the item with the same title.
$docs = 'https://processwire.com/docs/';
$examples = [
	'main' => ['Main Menu', [
		['Home', Website::linkPage, 1, '', 0, []],
		['Documentation', Website::linkExternal, 0, $docs, 0, [
			['Getting started', Website::linkExternal, 0, $docs . 'start/', 0, []],
			['API reference', Website::linkExternal, 0, 'https://processwire.com/api/ref/', 0, [
				['$pages', Website::linkExternal, 0, 'https://processwire.com/api/ref/pages/', 0, []],
				['$page', Website::linkExternal, 0, 'https://processwire.com/api/ref/page/', 0, []],
				['$sanitizer', Website::linkExternal, 0, 'https://processwire.com/api/ref/sanitizer/', 0, []],
			]],
			['Tutorials', Website::linkExternal, 0, $docs . 'tutorials/', 0, []],
		]],
		['Community', Website::linkExternal, 0, 'https://processwire.com/talk/', 1, [
			['Forum', Website::linkExternal, 0, 'https://processwire.com/talk/', 1, []],
			['Blog', Website::linkExternal, 0, 'https://processwire.com/blog/', 1, []],
			['Modules', Website::linkExternal, 0, 'https://processwire.com/modules/', 1, []],
		]],
	]],
	'footer' => ['Footer Menu', [
		['Home', Website::linkPage, 1, '', 0, []],
		['ProcessWire', Website::linkExternal, 0, 'https://processwire.com/', 1, [
			['Download', Website::linkExternal, 0, 'https://processwire.com/download/', 1, []],
			['About', Website::linkExternal, 0, 'https://processwire.com/about/', 1, []],
		]],
	]],
];

$addItems = static function (Page $parent, array $items) use (&$addItems, $pages, $linkType): void {
	foreach ($items as [$title, $type, $linkPageId, $url, $newTab, $children]) {
		$item = $pages->newPage(['template' => Website::template_menu_item, 'parent' => $parent]);
		$item->setArray([
			'title' => $title,
			'link_type' => $linkType[$type],
			'link_page' => $linkPageId,
			'link_url' => $url,
			'new_tab' => $newTab,
		]);
		$item->save();
		if ($children) $addItems($item, $children);
	}
};

$modules = wire()->modules;
$seeded = (array) ($modules->getConfig('Website', 'seeded') ?: []);
$seed = static function (string $key) use (&$seeded, $modules): void {
	$seeded[] = $key;
	$seeded = array_values(array_unique($seeded));
	$modules->saveConfig('Website', 'seeded', $seeded);
};
foreach ($examples as $name => [$title, $items]) {
	$exists = $menus->child("name=$name, include=all")->id;
	if (!$exists || !in_array("menu:$name", $seeded, true)) {
		$menu = $child($menus, Website::template_menu, $name, ['title' => $title]);
		$fresh = !$menu->numChildren(false);
		if ($fresh) $addItems($menu, $items);
		$seed("menu:$name");
		$seed("submenus:$name");
		if ($fresh) continue;
	}
	if (in_array("submenus:$name", $seeded, true)) continue;
	$menu = $menus->child("name=$name, include=all");
	foreach ($items as [$itemTitle, , , , , $children]) {
		if (!$children) continue;
		$item = $menu->child('title=' . wire()->sanitizer->selectorValue($itemTitle) . ', include=all');
		if (!$item->id) {
			// a top-level item that is new in the examples: add it with its sub items
			$addItems($menu, array_values(array_filter($items, fn($i) => $i[0] === $itemTitle)));
		} else if (!$item->numChildren(false)) {
			$addItems($item, $children);
		}
	}
	$seed("submenus:$name");
}

// ─── Page order ──────────────────────────────────────────────────────

// System page last, before Admin. The module's hooks keep it there.
/** @var Website $website */
$website = $modules->get('Website');
$website->sortSystemPage();
