<?php

namespace ProcessWire;

/**
 * Component: search input
 *
 * ~~~~~
 * <?= component('ui/input/search', ['name' => 'q', 'label' => 'Search']) ?>
 * ~~~~~
 *
 * Props: see ui/input/text
 *
 */

/** @var array $props */

echo component('ui/input/text', ['type' => 'search'] + $props);
