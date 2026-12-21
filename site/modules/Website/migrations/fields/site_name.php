<?php

namespace ProcessWire;

/**
 * Field: site_name
 */
return [
	'type' => 'text',
	'label' => 'Site name',
	'description' => 'Shown in the site header and at the end of each page title.',
	'textformatters' => ['TextformatterEntities'],
	'maxlength' => 255,
];
