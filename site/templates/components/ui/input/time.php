<?php

namespace ProcessWire;

/**
 * Component: time input
 *
 * ~~~~~
 * <?= component('ui/input/time', ['name' => 'time', 'label' => 'Time', 'value' => '14:30']) ?>
 * ~~~~~
 *
 * Props: see ui/input/text
 *
 */

/** @var array $props */

echo component('ui/input/text', ['type' => 'time'] + $props);
