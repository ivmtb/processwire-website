<?php

namespace ProcessWire;

/**
 * Field: logo
 */
return [
	'type' => 'image',
	'label' => 'Logo',
	'maxFiles' => 1,
	'outputFormat' => 2, // single image
	'extensions' => 'svg png jpg jpeg webp',
	'descriptionRows' => 0,
];
