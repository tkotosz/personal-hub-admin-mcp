<?php

declare(strict_types=1);

namespace App\Application\ChangeMemory\Data;

use App\Application\Shared\MemoryStep;
use App\Domain\BrainMemoryId;

/** The steps that make the changes, in order, every alias and link already found. */
final readonly class Plan
{
    /** @param list<MemoryStep> $steps */
    public function __construct(public BrainMemoryId $memory, public array $steps)
    {
    }
}
