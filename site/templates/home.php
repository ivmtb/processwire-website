<?php

namespace ProcessWire;

/**
 * Template: home
 *
 * Hero (title, summary, image), body text, and the homepage's children as cards.
 * Output goes into <main id="content"> of the layout (markup regions).
 *
 */

/** @var HomePage $page */

$page->layout = 'default';
$sections = $page->children();
?>

<main id="content">

	<?= component('hero', [
		'title' => $page->title,
		'summary' => $page->summary,
		'image' => pageImage($page),
		'actions' => $sections->count() ? [
			['label' => 'Explore', 'url' => '#sections'],
		] : [],
	]) ?>

	<?php if ($page->body): ?>
		<section class="py-5">
			<div class="container">
				<div class="row">
					<div class="lg:col-8">
						<?= $page->body ?>
					</div>
				</div>
			</div>
		</section>
	<?php endif; ?>

	<div id="sections">
		<?= component('card-grid', ['items' => $sections]) ?>
	</div>

</main>
