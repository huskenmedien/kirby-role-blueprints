<?php

use Kirby\Cms\App as Kirby;

load([
    'RoleBlueprints' => 'src/classes/RoleBlueprints.php'
], __DIR__);

Kirby::plugin('huskenmedien/kirby-role-blueprints', [
    'blueprints' => [
        'pages/default' => RoleBlueprints::read(__DIR__ .'/blueprints/pages/default.yml'),
    ]
]);