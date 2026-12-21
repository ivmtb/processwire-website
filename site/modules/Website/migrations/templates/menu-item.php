<?php

namespace ProcessWire;

/**
 * Template: menu-item
 *
 * One menu entry: a page or an external link. Items can be nested (dropdowns). Page
 * class: classes/MenuItemPage.php. Not viewable (no template file).
 *
 * showIf/requiredIf of link_page and link_url depend on the link type record ids, so they
 * are set in afterData.php.
 */
return [
	'label' => 'Menu item',
	'fields' => [
		'title' => [
			'label' => 'Title',
			'description' => '',
			'required' => 1,
		],
		'link_type' => [
			'required' => 1,
			'columnWidth' => 50,
		],
		'new_tab' => ['columnWidth' => 50],
		'link_page' => ['columnWidth' => 100, 'notes' => ''],
		'link_url' => ['columnWidth' => 100, 'notes' => ''],
	],
	'parentTemplates' => ['menu', 'menu-item'],
	'childTemplates' => ['menu-item'],
	'childNameFormat' => 'title',
	'pageLabelField' => 'fa-link title',
	'pageClass' => 'ProcessWire\MenuItemPage',
	'noShortcut' => 1,
];
