<?php

declare(strict_types=1);

namespace App\Application\ChangeMemory\Data;

use App\Application\Shared\Additions;
use App\Domain\BrainMemoryId;

use function Safe\preg_match;

/** The changes asked for one memory, checked: what is on the memory already is still to look up. */
final readonly class Changes
{
    /**
     * @param array<string, mixed> $fields what changeBrainMemory takes besides the memory
     * @param list<array{memoryId: string, type: string}> $unlink
     * @param list<string> $removeAliases alias IDs or texts
     * @param list<string> $removeReferences reference IDs or addresses
     * @param list<string> $removeNotes note IDs
     * @param list<array{noteId: string, text: string}> $changeNotes
     */
    public function __construct(
        public BrainMemoryId $memory,
        public array $fields,
        public array $unlink,
        public array $removeAliases,
        public array $removeReferences,
        public array $removeNotes,
        public array $changeNotes,
        public Additions $additions,
    ) {
    }

    public function none(): bool
    {
        return $this->fields === [] && $this->unlink === [] && $this->removeAliases === []
            && $this->removeReferences === [] && $this->removeNotes === [] && $this->changeNotes === []
            && $this->additions->none();
    }

    public function needsLookup(): bool
    {
        return $this->unlink !== [] || $this->removeReferences !== [] || $this->removeNotes !== []
            || $this->changeNotes !== [] || array_filter($this->removeAliases, self::isText(...)) !== [];
    }

    /** An alias given by its text, not its ID (`owner/<uuid>`). */
    public static function isText(string $alias): bool
    {
        return preg_match('~^(owner|claude|chatgpt|gemini|muse)/[0-9a-f-]{36}$~D', strtolower($alias)) !== 1;
    }
}
