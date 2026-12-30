<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

Tutor\Http\App::create(Tutor\Deps::fromConfig(Tutor\Config::fromEnv()))->run();
