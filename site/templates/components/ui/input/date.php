<?php

namespace ProcessWire;

/**
 * Component: date input
 *
 * ~~~~~
 * <?= component('ui/input/date', ['name' => 'day', 'label' => 'Day', 'value' => '2027-01-31']) ?>
 * ~~~~~
 *
 * Props: see ui/input/text
 *
 */

/** @var array $props */

echo component('ui/input/text', ['type' => 'date'] + $props);
