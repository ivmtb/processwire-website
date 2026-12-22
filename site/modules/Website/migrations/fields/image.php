<?php

namespace ProcessWire;

/**
 * Field: image
 */
return [
	'type' => 'image',
	'label' => 'Image',
	'description' => 'A single image for the page.',
	'maxFiles' => 1,
	'outputFormat' => 2, // single image
	'extensions' => 'jpg jpeg png gif',
	'textformatters' => ['TextformatterEntities'],
];
