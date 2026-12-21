<?php

namespace ProcessWire;

/**
 * Field: link_type
 *
 * Page or external link. Options are the records under /system/options/link-type/
 * (key = code, value = label). parent_id, template_id and defaultValue are set in
 * afterData.php, because those page ids differ per environment.
 */
return [
	'type' => 'page',
	'label' => 'Link type',
	'derefAsPage' => FieldtypePage::derefAsPageOrNullPage,
	'inputfield' => 'InputfieldRadios',
	'labelFieldName' => 'value',
	'optionColumns' => 1, // inline
];
