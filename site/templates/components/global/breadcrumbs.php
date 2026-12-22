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
<nav aria-label="Breadcrumb">
	<ol class="breadcrumb">
		<?php foreach ($current->parents() as $parent): ?>
			<li class="breadcrumb-item">
				<a href="<?= $parent->url ?>"><?= $parent->title ?></a>
			</li>
		<?php endforeach; ?>
		<li class="breadcrumb-item active" aria-current="page">
			<?= $current->title ?>
		</li>
	</ol>
</nav>