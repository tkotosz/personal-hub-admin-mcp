<?php

declare(strict_types=1);

namespace App\Tests;

use Tkotosz\Container\Container;
use Turnout\Kernel;

/**
 * The application's own container (config/services.php, as the kernel boots it), with
 * tests/services.php laid over it: the in-memory adapters in place of the real ones, and no runs
 * kept unless TURNOUT_EXAMPLES asks for the example runs. What the application tests (Behat calls
 * `create()` for each scenario, behat.php) and the port tests run on.
 */
final class TestContainer
{
    private function __construct()
    {
    }

    /** @param array<string, string|object|null> $overrides definitions one test needs in place of these */
    public static function create(array $overrides = []): Container
    {
        return Kernel::boot(dirname(__DIR__), [...self::services(), ...$overrides])->container();
    }

    /** @return array<string, string|object|null> tests/services.php's definitions */
    public static function services(): array
    {
        /** @var array<string, string|object|null> */
        return require __DIR__ . '/services.php';
    }
}
