<?php

namespace ProcessWire;

/**
 * Field: key
 */
return [
	'type' => 'text',
	'label' => 'Key',
	'description' => 'Identifier, e.g. "phone" or "footer_text". Also used for the page name.',
	'required' => 1,
	'maxlength' => 255,
	'textformatters' => ['TextformatterEntities'],
];
