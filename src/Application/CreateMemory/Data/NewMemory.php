<?php

declare(strict_types=1);

namespace App\Application\CreateMemory\Data;

use App\Application\Shared\Additions;

/** A memory to make, its input checked: what createBrainMemory takes, then what is added to it. */
final readonly class NewMemory
{
    /** @param array<string, mixed> $input */
    public function __construct(public array $input, public Additions $additions)
    {
    }
}
