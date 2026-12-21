<?php

namespace ProcessWire;

/**
 * Template: menu
 *
 * A navigation menu (Main Menu, Footer Menu). Lives in the "menus" collection under the
 * system page; its children are the menu items. Not viewable (no template file).
 */
return [
	'label' => 'Menu',
	'fields' => [
		'title',
	],
	'parentTemplates' => ['collection'],
	'childTemplates' => ['menu-item'],
	'childNameFormat' => 'title', // skip the add form for items
	'pageLabelField' => 'fa-bars title',
	'noShortcut' => 1,
];
