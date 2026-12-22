<?php

namespace ProcessWire;

/**
 * Component: number input
 *
 * ~~~~~
 * <?= component('ui/input/number', ['name' => 'guests', 'label' => 'Guests', 'attrs' => ['min' => 1, 'max' => 10]]) ?>
 * ~~~~~
 *
 * Props: see ui/input/text
 *
 */

/** @var array $props */

echo component('ui/input/text', ['type' => 'number'] + $props);
