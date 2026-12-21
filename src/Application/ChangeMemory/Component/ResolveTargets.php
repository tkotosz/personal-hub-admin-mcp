<?php

declare(strict_types=1);

namespace App\Application\ChangeMemory\Component;

use App\Application\ChangeMemory\Data\Changes;
use App\Application\ChangeMemory\Data\Plan;
use App\Application\Shared\BrainPayload;
use App\Application\Shared\MemoryFields;
use App\Application\Shared\MemoryStep;
use App\Domain\Gateway;
use App\Domain\Problem;

/**
 * Turns the changes into steps. An alias given by its text and a link to take away are found on
 * the memory first, so that one that is not there is refused before anything is changed.
 */
final readonly class ResolveTargets
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Changes $changes): Plan|Problem
    {
        $aliases = [];
        $links = [];
        if ($changes->needsLookup()) {
            $parts = $this->parts($changes);
            if ($parts instanceof Problem) {
                return $parts;
            }
            [$aliases, $links] = $parts;
        }
        $id = $changes->memory->asString();
        $steps = [];
        if ($changes->fields !== []) {
            $steps[] = new MemoryStep(
                'ChangeMemory',
                'changeBrainMemory',
                ['memoryId' => $id] + $changes->fields,
                'changed ' . implode(', ', array_keys($changes->fields)),
            );
        }
        foreach ($changes->unlink as $unlink) {
            $found = $links[$unlink['memoryId'] . ' ' . $unlink['type']] ?? [];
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
            $aliasId = Changes::isText($alias) ? $aliases[mb_strtolower($alias, 'UTF-8')] ?? null : strtolower($alias);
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

        return new Plan($changes->memory, [...$steps, ...MemoryFields::extensions(
            $changes->memory,
            $changes->addAliases,
            $changes->link
        )]);
    }

    /**
     * Alias IDs by lower-case text, and link IDs by "<other memory> <type>".
     *
     * @return array{array<string, string>, array<string, list<string>>}|Problem
     */
    private function parts(Changes $changes): array|Problem
    {
        $result = $this->gateway->execute('ReadMemoryParts', ['id' => $changes->memory->asString()]);
        if ($result instanceof Problem) {
            return $result;
        }
        $memory = $result->data['brainMemory'] ?? null;
        if (!is_array($memory) || ($memory['deletedAt'] ?? null) !== null) {
            return new Problem('not_found', 'The memory is missing or deleted. Verify the memory ID in Brain.');
        }
        if (!is_array($memory['aliases'] ?? null) || !is_array($memory['links'] ?? null)) {
            return BrainPayload::unconfirmed(false);
        }
        $aliases = [];
        foreach ($memory['aliases'] as $alias) {
            if (is_array($alias) && is_string($alias['id'] ?? null) && is_string($alias['name'] ?? null)) {
                $aliases[mb_strtolower($alias['name'], 'UTF-8')] = $alias['id'];
            }
        }
        $links = [];
        foreach ($memory['links'] as $link) {
            $other = is_array($link) && is_array($link['other'] ?? null) ? $link['other']['id'] ?? null : null;
            if (
                is_array($link) && is_string($link['id'] ?? null) && is_string($link['type'] ?? null)
                && is_string($other)
            ) {
                $links[strtolower($other) . ' ' . $link['type']][] = $link['id'];
            }
        }

        return [$aliases, $links];
    }
}
