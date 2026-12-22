<?php

namespace ProcessWire;

/** @var Page $page */
/** @var Config $config */
/** @var DartSass $sass */

?>
<!DOCTYPE html>
<html lang="<?= languageCode() ?>">

<head id="html-head">
  <?= component('global/meta', is_array($page->metaTags) ? $page->metaTags : []) ?>

  <link rel="preload" href="<?= $config->urls->templates ?>assets/fonts/inter/inter-latin.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= $sass->compile('assets/scss/main.scss', 'assets/css/main.css') ?>">
  <?php
  // Names used by import statements. Has to stay above the first module script. 
  ?>
  <?php
  echo importMap([
    'bootstrap/' => 'lib/bootstrap/js/dist/',
    '@floating-ui/dom' => 'lib/floating-ui/dom.js',
    '@floating-ui/core' => 'lib/floating-ui/core.js',
    'vanilla-calendar-pro' => 'lib/vanilla-calendar-pro/index.js',
  ]) ?>

  <script type="module" src="<?= $config->versionUrl($config->urls->templates . 'assets/js/main.js', true) ?>"></script>
  <script defer src="<?= $config->versionUrl($config->urls->templates . 'lib/htmx/htmx.min.js', true) ?>"></script>

  <region id="head"></region>
</head>

<body id="html-body" class="d-flex flex-column min-vh-100">

  <?php
  echo component('global/navbar', [
    'cta' => ['label' => 'Get started', 'url' => 'https://processwire.com/docs/start/', 'newTab' => true],
  ]);
  ?>

  <main id="content">
    <!-- slot: template files replace this -->
  </main>

  <?= component('global/footer') ?>

</body>

</html>