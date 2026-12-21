<?php

declare(strict_types=1);

use Turnout\Kernel;

require dirname(__DIR__) . '/vendor/autoload.php';

Kernel::boot(dirname(__DIR__))->serve();
