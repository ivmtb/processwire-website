<?php

namespace ProcessWire;

/**
 * Template: contact
 *
 * The contact page: title, summary and body text, with the contact form. Only one page can
 * use it; that page is created in afterData.php.
 */
return [
	'label' => 'Contact',
	'icon' => 'envelope-o',
	'fields' => [
		'title',
		'summary',
		'body',
		'seo',
	],
	'noParents' => -1, // only one page may use this template
];
