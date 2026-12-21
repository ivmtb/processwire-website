<?php

namespace ProcessWire;

/** @var Page $page */
/** @var Config $config */
/** @var WireInput $input */

// ?htmx=1: output only what the template file rendered, without a layout (no <head>,
// styles or scripts). For htmx requests that swap a region: hx-swap="outerHTML".
if ($input->get->int('htmx') === 1) return;

if (!empty($page->layout)) {
	include $config->paths->templates . "layouts/{$page->layout}.php";
} else {
	include $config->paths->templates . "layouts/default.php";
}
