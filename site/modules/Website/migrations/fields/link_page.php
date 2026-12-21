<?php

namespace ProcessWire;

/**
 * Field: link_page
 *
 * Single page to link to (menu items, buttons, teasers).
 */
return [
	'type' => 'page',
	'label' => 'Link to page',
	'derefAsPage' => FieldtypePage::derefAsPageOrNullPage,
	'inputfield' => 'InputfieldPageListSelect',
	'parent_id' => 0, // any page (Home included)
];
