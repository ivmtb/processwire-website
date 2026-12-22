<?php

namespace ProcessWire;

/**
 * Component: hero
 *
 * Large intro section: title, summary, buttons and an optional image beside them.
 *
 * ~~~~~
 * <?= component('home/hero', [
 *   'title' => $page->title,
 *   'summary' => $page->summary,
 *   'image' => pageImage($page),
 *   'actions' => [
 *     ['label' => 'Get started', 'url' => '/docs/'],
 *     ['label' => 'Learn more', 'url' => '/about/', 'style' => 'outline'],
 *   ],
 * ]) ?>
 * ~~~~~
 *
 * Props:
 * - title (string): Heading, already entity-encoded (formatted field value)
 * - summary (string): Intro text, already entity-encoded
 * - image (Pageimage|null): Image shown beside the text
 * - actions (array): Buttons: ['label', 'url', 'style' => 'solid'|'outline', 'newTab' => bool]
 *
 */

/** @var Sanitizer $sanitizer */
/** @var array $props */

$title = $props['title'] ?? '';
$summary = $props['summary'] ?? '';
$image = $props['image'] ?? null;
$actions = $props['actions'] ?? [];

?>
<section class="hero section-lg bg-1">
	<div class="container">
		<div class="row g-8 align-items-center">

			<div class="<?= $image instanceof Pageimage ? 'lg:col-6' : 'lg:col-8' ?>">
				<h1 class="fs-5xl fw-bold text-balance mb-5"><?= $title ?></h1>
				<?php if ($summary): ?>
					<p class="fs-xl fg-2 mb-6"><?= $summary ?></p>
				<?php endif; ?>

				<?php if ($actions): ?>
					<div class="d-flex flex-wrap gap-3">
						<?php foreach ($actions as $action): ?>
							<?php if (empty($action['label']) || empty($action['url'])) continue; ?>
							<?php $style = ($action['style'] ?? 'solid') === 'outline' ? 'btn-outline' : 'btn-solid'; ?>
							<a class="btn btn-lg <?= $style ?> theme-primary" href="<?= $sanitizer->entities($action['url']) ?>"<?= !empty($action['newTab']) ? " target='_blank' rel='noopener'" : '' ?>>
								<?= $sanitizer->entities($action['label']) ?>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

			<?php if ($image instanceof Pageimage): ?>
				<div class="lg:col-6">
					<img class="w-100 rounded-3 object-fit-cover ratio-4x3" src="<?= $image->size(1200, 900)->url ?>" alt="<?= $image->description ?: $title ?>" width="1200" height="900">
				</div>
			<?php endif; ?>

		</div>
	</div>
</section>
