<?php

namespace ProcessWire;

/** @var Page $page */
/** @var Config $config */
/** @var DartSass $sass */

?>
<!DOCTYPE html>
<html lang="en">

<head id="html-head">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $page->title ?></title>
  <link rel="stylesheet" href="<?= $sass->compile('assets/scss/main.scss', 'assets/css/main.css') ?>">
  <script type="module" src="<?= $config->versionUrl($config->urls->templates . 'lib/bootstrap/js/bootstrap.bundle.min.js', true) ?>"></script>
  <script defer src="<?= $config->versionUrl($config->urls->templates . 'lib/htmx/htmx.min.js', true) ?>"></script>

  <region id="head"></region>
</head>

<body id="html-body">

  <main id="content">
    <!-- slot: template files replace this -->
  </main>

</body>

</html>