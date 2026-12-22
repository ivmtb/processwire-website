<?php

namespace ProcessWire;

/**
 * Component: datetime-local input
 *
 * ~~~~~
 * <?= component('ui/input/datetime-local', ['name' => 'start', 'label' => 'Start', 'value' => '2027-01-31T14:30']) ?>
 * ~~~~~
 *
 * Props: see ui/input/text
 *
 */

/** @var array $props */

echo component('ui/input/text', ['type' => 'datetime-local'] + $props);
