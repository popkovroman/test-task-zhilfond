<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Framework\Console\CommandRunner;

$container = require __DIR__ . '/../app/bootstrap.php';

$commandRunner = $container->get(CommandRunner::class);

exit($commandRunner->run($argv));

