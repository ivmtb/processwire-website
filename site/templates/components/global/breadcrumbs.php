<?php

namespace ProcessWire;

/**
 * Component: breadcrumbs
 *
 * Trail from the homepage to the current page. Renders nothing on the homepage.
 *
 * ~~~~~
 * <?= component('global/breadcrumbs') ?>
 * <?= component('global/breadcrumbs', ['current' => $otherPage]) ?>
 * ~~~~~
 *
 * Props:
 * - current (Page): Page the trail ends at (default: the page being viewed)
 *
 */

/** @var Page $page */
/** @var array $props */

$current = $props['current'] ?? $page;
if (!$current instanceof Page || $current->id === 1) return;

?>
<nav class="mb-5" aria-label="Breadcrumb">
	<ol class="breadcrumb">
		<?php foreach ($current->parents() as $parent): ?>
			<li class="breadcrumb-item">
				<a class="breadcrumb-link" href="<?= $parent->url ?>"><?= $parent->title ?></a>
			</li>
			<li class="breadcrumb-divider" aria-hidden="true"></li>
		<?php endforeach; ?>
		<li class="breadcrumb-item">
			<span class="breadcrumb-link active" aria-current="page"><?= $current->title ?></span>
		</li>
	</ol>
</nav>