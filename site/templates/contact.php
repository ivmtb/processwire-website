<?php

namespace ProcessWire;

/**
 * Template: contact
 *
 * Breadcrumbs, title and summary, body text and the contact form.
 * Output goes into <main id="content"> of the layout (markup regions).
 *
 */

/** @var ContactPage $page */

$page->layout = 'default';
?>

<main id="content">

	<article class="section">
		<div class="container">
			<?= component('global/breadcrumbs') ?>

			<div class="row">
				<div class="lg:col-8">
					<header class="mb-7">
						<h1 class="fs-4xl fw-bold text-balance mb-4"><?= $page->title ?></h1>
						<?php if ($page->summary): ?>
							<p class="fs-lg fg-2 mb-0"><?= $page->summary ?></p>
						<?php endif; ?>
					</header>

					<?php if ($page->body): ?>
						<div class="mb-7"><?= $page->body ?></div>
					<?php endif; ?>

					<?= component('contact/form') ?>
				</div>
			</div>
		</div>
	</article>

</main>
