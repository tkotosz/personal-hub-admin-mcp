<?php

declare(strict_types=1);

namespace App\Application\ChangeMemory\Data;

use App\Domain\BrainMemoryId;

use function Safe\preg_match;

/** The changes asked for one memory, checked: what is still to look up (alias texts, links) is as given. */
final readonly class Changes
{
    /**
     * @param array<string, mixed> $fields what changeBrainMemory takes besides the memory
     * @param list<string> $addAliases
     * @param list<string> $removeAliases alias IDs or texts
     * @param list<array{memoryId: string, type: string}> $link
     * @param list<array{memoryId: string, type: string}> $unlink
     */
    public function __construct(
        public BrainMemoryId $memory,
        public array $fields,
        public array $addAliases,
        public array $removeAliases,
        public array $link,
        public array $unlink,
    ) {
    }

    public function needsLookup(): bool
    {
        return $this->unlink !== [] || array_filter($this->removeAliases, self::isText(...)) !== [];
    }

    /** An alias given by its text, not its ID (`owner/<uuid>`). */
    public static function isText(string $alias): bool
    {
        return preg_match('~^(owner|claude)/[0-9a-f-]{36}$~D', strtolower($alias)) !== 1;
    }
}
