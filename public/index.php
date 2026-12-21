<?php
declare(strict_types=1);

require dirname(__DIR__).'/vendor/autoload.php';

Turnout\Kernel::boot(dirname(__DIR__))->serve();
