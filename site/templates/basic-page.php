<?php

namespace ProcessWire;

/**
 * Template: basic-page
 *
 * Breadcrumbs, title and summary, image, body text, and child pages as cards.
 * Output goes into <main id="content"> of the layout (markup regions).
 *
 */

/** @var BasicPagePage $page */

$page->layout = 'default';
$image = pageImage($page);
?>

<main id="content">

	<article class="py-5">
		<div class="container">
			<?= component('breadcrumbs') ?>

			<div class="row">
				<div class="lg:col-8">
					<header class="mb-4">
						<h1 class="fs-4xl fw-bold text-balance mb-2"><?= $page->title ?></h1>
						<?php if ($page->summary): ?>
							<p class="fs-lg fg-2 mb-0"><?= $page->summary ?></p>
						<?php endif; ?>
					</header>

					<?php if ($image): ?>
						<figure class="mb-4">
							<img class="w-100 rounded-3 object-fit-cover ratio-16x9" src="<?= $image->size(1200, 675)->url ?>" alt="<?= $image->description ?>" width="1200" height="675">
							<?php if ($image->description): ?>
								<figcaption class="small fg-2 mt-2"><?= $image->description ?></figcaption>
							<?php endif; ?>
						</figure>
					<?php endif; ?>

					<?= $page->body ?>
				</div>
			</div>
		</div>
	</article>

	<?= component('card-grid', ['title' => 'In this section', 'items' => $page->children()]) ?>

</main>
