<?php

namespace ProcessWire;

/**
 * Field: summary
 */
return [
	'type' => 'textarea',
	'label' => 'Summary',
	'description' => 'A short introduction to the page, used in page headers, listings and search engine descriptions.',
	'textformatters' => ['TextformatterEntities'],
	'rows' => 3,
];
