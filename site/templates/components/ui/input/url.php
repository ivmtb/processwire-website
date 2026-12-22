<?php

namespace ProcessWire;

/**
 * Component: url input
 *
 * ~~~~~
 * <?= component('ui/input/url', ['name' => 'homepage', 'label' => 'Homepage']) ?>
 * ~~~~~
 *
 * Props: see ui/input/text (default autocomplete: 'url')
 *
 */

/** @var array $props */

echo component('ui/input/text', ['type' => 'url'] + $props + ['autocomplete' => 'url']);
