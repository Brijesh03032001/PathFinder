<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

Pathfinder\Http\App::create(__DIR__ . '/../data')->run();
