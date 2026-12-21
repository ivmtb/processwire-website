<?php

namespace ProcessWire;

/**
 * Template: collection
 *
 * Generic folder: parent page for records and any other kind of page. Not viewable
 * (no template file).
 */
return [
	'label' => 'Collection',
	'icon' => 'folder-o',
	'fields' => [
		'title',
	],
	// children named from their key (records) or title (anything else) on first save,
	// so the add form is skipped once a template is picked
	'childNameFormat' => 'key|title',
	'sortfield' => 'sort',
];
