<?php

namespace ProcessWire;

/**
 * Component: password input
 *
 * ~~~~~
 * <?= component('ui/input/password', ['name' => 'pass', 'label' => 'Password']) ?>
 * ~~~~~
 *
 * Props: see ui/input/text (default autocomplete: 'current-password')
 *
 */

/** @var array $props */

echo component('ui/input/text', ['type' => 'password'] + $props + ['autocomplete' => 'current-password']);
