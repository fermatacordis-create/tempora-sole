<?php
// This file is part of Tempora for Moodle.
//
// Tempora is free software: you can redistribute it and/or modify it under the terms of the
// GNU General Public License as published by the Free Software Foundation, either version 3
// of the License, or (at your option) any later version.

defined('MOODLE_INTERNAL') || die();

$definitions = [
    // Los exámenes que ve cada persona, para no buscarlos en cada página.
    'banner' => [
        'mode' => cache_store::MODE_SESSION,
        'simpledata' => true,
        'ttl' => 300,
    ],
];
