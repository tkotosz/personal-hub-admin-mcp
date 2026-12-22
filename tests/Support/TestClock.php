<?php

declare(strict_types=1);

namespace App\Tests\Support;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use Safe\DateTimeImmutable as SafeDateTimeImmutable;

/** The time a scenario sets; the real one until it does. Each scenario has a new one, as its container. */
final class TestClock implements ClockInterface
{
    private ?DateTimeImmutable $time = null;

    public function set(string $time): void
    {
        $this->time = new SafeDateTimeImmutable($time);
    }

    public function now(): DateTimeImmutable
    {
        return $this->time ?? new SafeDateTimeImmutable();
    }
}
