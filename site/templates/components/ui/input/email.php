<?php

namespace ProcessWire;

/**
 * Component: email input
 *
 * ~~~~~
 * <?= component('ui/input/email', ['name' => 'email', 'label' => 'Email']) ?>
 * ~~~~~
 *
 * Props: see ui/input/text (default autocomplete: 'email')
 *
 */

/** @var array $props */

echo component('ui/input/text', ['type' => 'email'] + $props + ['autocomplete' => 'email']);
