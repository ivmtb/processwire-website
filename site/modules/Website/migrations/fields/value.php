<?php

namespace ProcessWire;

/**
 * Field: value
 *
 * Plain text, no textformatters: may hold any data (text, JSON, URLs). Entity-encode it
 * when it is output in markup.
 */
return [
	'type' => 'textarea',
	'label' => 'Value',
	'contentType' => 0, // plain text
	'rows' => 5,
];
