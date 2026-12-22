<?php

declare(strict_types=1);

namespace App\Application\Shared;

use App\Domain\BrainMemoryId;

/** What is added to a memory, each a mutation of its own: notes, other names, links, references. */
final readonly class Additions
{
    /**
     * @param list<string> $notes
     * @param list<string> $aliases
     * @param list<array{memoryId: string, type: string}> $links
     * @param list<string> $references addresses
     */
    public function __construct(
        public array $notes,
        public array $aliases,
        public array $links,
        public array $references,
    ) {
    }

    public function none(): bool
    {
        return $this->notes === [] && $this->aliases === [] && $this->links === [] && $this->references === [];
    }

    /** @return list<MemoryStep> */
    public function steps(BrainMemoryId $memory): array
    {
        $id = $memory->asString();
        $steps = [];
        foreach ($this->notes as $index => $note) {
            $steps[] = new MemoryStep(
                'AddMemoryNote',
                'addBrainNote',
                ['memoryId' => $id, 'text' => $note],
                'added note ' . ($index + 1),
            );
        }
        foreach ($this->aliases as $alias) {
            $steps[] = new MemoryStep(
                'AddMemoryAlias',
                'addBrainAlias',
                ['memoryId' => $id, 'alias' => $alias],
                "added alias \"$alias\"",
            );
        }
        foreach ($this->links as $link) {
            $steps[] = new MemoryStep(
                'LinkMemories',
                'linkBrainMemories',
                ['fromId' => $id, 'toId' => $link['memoryId'], 'type' => $link['type']],
                "linked to {$link['memoryId']} as {$link['type']}",
            );
        }
        foreach ($this->references as $address) {
            $steps[] = new MemoryStep(
                'AddMemoryReference',
                'addBrainReference',
                ['memoryId' => $id, 'address' => $address],
                "added reference $address",
            );
        }

        return $steps;
    }
}
