<?php

namespace ProcessWire;

/**
 * Template: record
 *
 * Generic key/value record. Only under a collection or another record; children are
 * records. No title: the page list shows the key, and the page name comes from the key
 * on first save. Not viewable (no template file).
 */
return [
	'label' => 'Record',
	// title is a global field: noGlobal + exact field list keep it off this template
	'noGlobal' => 1,
	'fields-' => [
		'key' => ['columnWidth' => 100],
		'value',
	],
	'parentTemplates' => ['collection', 'record'],
	'childTemplates' => ['record'],
	'childNameFormat' => 'key',
	// icon and label field share this setting: "fa-{icon} {field}"
	'pageLabelField' => 'fa-tag key',
];
