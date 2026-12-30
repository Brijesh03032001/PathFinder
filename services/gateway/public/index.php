<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

Gateway\Http\App::create(Gateway\Deps::fromConfig(Gateway\Config::fromEnv()))->run();
