<?php

namespace ProcessWire;

/** @var RockMigrations $rm */
$rm = $this->wire->modules->get('RockMigrations');
// $rm->createField('demo');
// $rm->setTemplateData('home', [
//   'fields' => [
//     'title',
//     'demo',
//   ],
// ]);

$rm->installModule('DartSass');
$rm->installModule('WebsiteCache');
