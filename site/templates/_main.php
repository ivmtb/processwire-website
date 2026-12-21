<?php

namespace ProcessWire;

if (!empty($page->layout)) {
	include $config->paths->templates . "layouts/{$page->layout}.php";
} else {
	include $config->paths->templates . "layouts/default.php";
}
