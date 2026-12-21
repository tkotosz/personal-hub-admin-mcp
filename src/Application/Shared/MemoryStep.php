<?php

declare(strict_types=1);

namespace App\Application\Shared;

/** One change of a memory, one registered mutation: its operation, its field of the answer, its input. */
final readonly class MemoryStep
{
    /** @param array<string, mixed> $input */
    public function __construct(
        public string $operation,
        public string $field,
        public array $input,
        public string $what,
    ) {
    }
}
