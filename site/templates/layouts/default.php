<?php

namespace ProcessWire;

/** @var Page $page */

?>
<!DOCTYPE html>
<html lang="en">

<head id="html-head">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= $page->title ?></title>

  <region id="head"></region>
</head>

<body id="html-body">

  <main id="content">
    <!-- slot: template files replace this -->
  </main>

</body>

</html>