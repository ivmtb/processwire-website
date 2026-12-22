<?php

namespace ProcessWire;

/**
 * Template: collection
 *
 * Generic folder: parent page for records and any other kind of page. Only under the
 * system page or another collection. Not viewable (no template file).
 */
return [
	'label' => 'Collection',
	'icon' => 'folder-o',
	'fields' => [
		'title',
	],
	'parentTemplates' => ['system', 'collection'],
	// children named from their key (records) or title (anything else) on first save,
	// so the add form is skipped once a template is picked
	'childNameFormat' => 'key|title',
	'sortfield' => 'sort',
];
