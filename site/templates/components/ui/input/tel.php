<?php

namespace ProcessWire;

/**
 * Component: tel input
 *
 * ~~~~~
 * <?= component('ui/input/tel', ['name' => 'phone', 'label' => 'Phone']) ?>
 * ~~~~~
 *
 * Props: see ui/input/text (default autocomplete: 'tel')
 *
 */

/** @var array $props */

echo component('ui/input/text', ['type' => 'tel'] + $props + ['autocomplete' => 'tel']);
