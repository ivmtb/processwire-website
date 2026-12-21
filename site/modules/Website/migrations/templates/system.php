<?php

namespace ProcessWire;

/**
 * Template: system
 *
 * The system page: site settings, and parent of content that is not on the front end
 * (menu items etc.). No template file, so it is never viewable. Its title is an internal
 * label only, so it is hidden in the editor.
 */
return [
	'label' => 'System',
	'icon' => 'cog',
	'fields' => [
		'title' => [
			'collapsed' => Inputfield::collapsedHidden,
			'columnWidth' => 100,
		],
		'site_name' => ['columnWidth' => 100],
		'logo',
	],
	'noParents' => -1, // only one page may use this template
	'noMove' => 1,
	'noTrash' => 1,
	'noSettings' => 1,
	'noChangeTemplate' => 1,
	'noUnpublish' => 1,
	'noShortcut' => 1,
	// children named from their key (records) or title (anything else) on first save
	'childNameFormat' => 'key|title',
];
