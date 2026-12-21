<?php

declare(strict_types=1);

namespace App\Application\CreateMemory\Data;

use App\Application\Shared\Applied;
use App\Domain\BrainMemoryId;

/** The memory made, with the step that made it, and what is still to add. */
final readonly class Created
{
    /**
     * @param list<string> $aliases
     * @param list<array{memoryId: string, type: string}> $links
     */
    public function __construct(
        public BrainMemoryId $memory,
        public Applied $step,
        public array $aliases,
        public array $links,
    ) {
    }
}
