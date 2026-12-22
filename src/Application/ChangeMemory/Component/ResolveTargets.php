<?php

declare(strict_types=1);

namespace App\Application\ChangeMemory\Component;

use App\Application\ChangeMemory\Data\Changes;
use App\Application\ChangeMemory\Data\Parts;
use App\Application\ChangeMemory\Data\Plan;
use App\Application\Shared\BrainPayload;
use App\Application\Shared\MemoryStep;
use App\Domain\Gateway;
use App\Domain\Problem;

/**
 * Turns the changes into steps. An alias given by its text, and a link, a reference and a note, are
 * found on the memory first, so that one that is not there is refused before anything is changed.
 */
final readonly class ResolveTargets
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Changes $changes): Plan|Problem
    {
        $parts = $changes->needsLookup() ? $this->parts($changes) : Parts::none();
        if ($parts instanceof Problem) {
            return $parts;
        }
        $removals = self::removals($changes, $parts);
        if ($removals instanceof Problem) {
            return $removals;
        }
        $id = $changes->memory->asString();
        $fields = $changes->fields === [] ? [] : [new MemoryStep(
            'ChangeMemory',
            'changeBrainMemory',
            ['memoryId' => $id] + $changes->fields,
            'changed ' . implode(', ', array_keys($changes->fields)),
        )];

        return new Plan($changes->memory, [...$fields, ...$removals, ...$changes->additions->steps($changes->memory)]);
    }

    /** @return list<MemoryStep>|Problem what goes, then the notes rewritten */
    private static function removals(Changes $changes, Parts $parts): array|Problem
    {
        $steps = [];
        foreach ($changes->unlink as $unlink) {
            $found = $parts->links($unlink['memoryId'], $unlink['type']);
            if ($found === []) {
                return new Problem('not_found', "The memory has no {$unlink['type']} link with {$unlink['memoryId']}.");
            }
            foreach ($found as $linkId) {
                $steps[] = new MemoryStep(
                    'UnlinkMemories',
                    'unlinkBrainMemories',
                    ['linkId' => $linkId],
                    "removed the {$unlink['type']} link with {$unlink['memoryId']}",
                );
            }
        }
        foreach ($changes->removeAliases as $alias) {
            $aliasId = Changes::isText($alias) ? $parts->alias($alias) : strtolower($alias);
            if ($aliasId === null) {
                return new Problem('not_found', "The memory has no alias \"$alias\".");
            }
            $steps[] = new MemoryStep(
                'RemoveMemoryAlias',
                'removeBrainAlias',
                ['aliasId' => $aliasId],
                "removed alias \"$alias\""
            );
        }
        foreach ($changes->removeReferences as $given) {
            $referenceId = $parts->reference($given);
            if ($referenceId === null) {
                return new Problem('not_found', "The memory has no reference $given.");
            }
            $steps[] = new MemoryStep(
                'RemoveMemoryReference',
                'removeBrainReference',
                ['referenceId' => $referenceId],
                "removed reference $given",
            );
        }
        foreach ($changes->removeNotes as $noteId) {
            if (!$parts->hasNote($noteId)) {
                return self::noSuchNote($noteId);
            }
            $steps[] = new MemoryStep(
                'RemoveMemoryNote',
                'removeBrainNote',
                ['noteId' => $noteId],
                "removed note $noteId",
            );
        }
        foreach ($changes->changeNotes as $note) {
            if (!$parts->hasNote($note['noteId'])) {
                return self::noSuchNote($note['noteId']);
            }
            $steps[] = new MemoryStep(
                'ChangeMemoryNote',
                'changeBrainNote',
                $note,
                "changed note {$note['noteId']}",
            );
        }

        return $steps;
    }

    private static function noSuchNote(string $noteId): Problem
    {
        return new Problem('not_found', "The memory has no note $noteId. read_memory gives the IDs of its notes.");
    }

    private function parts(Changes $changes): Parts|Problem
    {
        $result = $this->gateway->execute('ReadMemoryParts', ['id' => $changes->memory->asString()]);
        if ($result instanceof Problem) {
            return $result;
        }
        $memory = $result->data['brainMemory'] ?? null;
        if (!is_array($memory) || ($memory['deletedAt'] ?? null) !== null) {
            return new Problem('not_found', 'The memory is missing or deleted. Verify the memory ID in Brain.');
        }

        return Parts::of($memory) ?? BrainPayload::unconfirmed(false);
    }
}
