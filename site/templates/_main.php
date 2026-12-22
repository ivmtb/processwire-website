<?php

namespace ProcessWire;

/** @var Page $page */
/** @var Config $config */

if (!empty($page->layout)) {
	include $config->paths->templates . "layouts/{$page->layout}.php";
} else {
	include $config->paths->templates . "layouts/default.php";
}
