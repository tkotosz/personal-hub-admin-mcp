<?php

declare(strict_types=1);

namespace App\Application\CreateMemory\Data;

/** A memory to make, its input checked: what createBrainMemory takes, then the aliases and links to add. */
final readonly class NewMemory
{
    /**
     * @param array<string, mixed> $input
     * @param list<string> $aliases
     * @param list<array{memoryId: string, type: string}> $links
     */
    public function __construct(public array $input, public array $aliases, public array $links)
    {
    }
}
