<?php

namespace ProcessWire;

/**
 * Field: seo
 *
 * Title, description and image for search engines and social networks, in a tab of the
 * page editor. It has its own values of the generic fields title, summary and image. Empty
 * ones fall back to the page's own fields (components/global/meta.php).
 */
return [
	'type' => 'FieldsetPage',
	'label' => 'SEO',
	'icon' => 'search',
	'collapsed' => Inputfield::collapsedTab,
	'fields' => [
		'title' => [
			'label' => 'Title',
			'description' => 'Shown in search results and browser tabs, followed by the site name.',
			'notes' => 'Leave empty to use the page title.',
			'required' => 0,
		],
		'summary' => [
			'label' => 'Description',
			'description' => 'Shown below the title in search results. Shortened to 160 characters.',
			'notes' => 'Leave empty to use the page summary.',
		],
		'image' => [
			'label' => 'Image',
			'description' => 'Shown when the page is shared on social networks. Cropped to 1200 × 630 pixels.',
			'notes' => 'Leave empty to use the page image.',
		],
	],
];
