<?php

declare(strict_types=1);

namespace App\Application\ReadMemory\Component;

use App\Application\Shared\BrainPayload;
use App\Application\Shared\MemoryRows;
use App\Domain\BrainMemoryId;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class FindMemory
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $id = BrainMemoryId::fromAnyMind($input->data['memoryId'] ?? null);
        if ($id instanceof Problem) {
            return $id;
        }
        $result = $this->gateway->execute('ReadMemory', ['id' => $id->asString()]);
        if ($result instanceof Problem) {
            return $result;
        }
        if (array_key_exists('brainMemory', $result->data) && $result->data['brainMemory'] === null) {
            return new Problem('not_found', 'There is no memory with this ID. Find it with search_memories.');
        }
        $memory = $result->data['brainMemory'] ?? null;
        if (
            !is_array($memory) || ($memory['id'] ?? null) !== $id->asString()
            || !is_string($memory['kind'] ?? null) || !is_string($memory['title'] ?? null)
        ) {
            return BrainPayload::unconfirmed(false);
        }
        $place = $memory['happenedIn'] ?? null;

        return new Reply([
            'memoryId' => $id->asString(),
            'kind' => $memory['kind'],
            'title' => $memory['title'],
            'adminPath' => '/brain/memories/' . $id->asString(),
            'deletedAt' => $memory['deletedAt'] ?? null,
            'why' => $memory['why'] ?? null,
            'appliesWhen' => $memory['appliesWhen'] ?? null,
            'origin' => $memory['origin'] ?? null,
            'evidence' => $memory['evidence'] ?? null,
            'happenedFrom' => $memory['happenedFrom'] ?? null,
            'happenedTo' => $memory['happenedTo'] ?? null,
            'happenedIn' => is_array($place) ? MemoryRows::memory($place) : null,
            'properties' => MemoryRows::object($memory['properties'] ?? null),
            'notes' => MemoryRows::each($memory['notes'] ?? null, static fn(array $note): array => [
                'noteId' => $note['id'] ?? null, 'text' => $note['text'] ?? null,
                'madeBy' => $note['madeBy'] ?? null, 'writtenAt' => $note['writtenAt'] ?? null,
            ]),
            'aliases' => MemoryRows::each($memory['aliases'] ?? null, static fn(array $alias): array => [
                'aliasId' => $alias['id'] ?? null, 'name' => $alias['name'] ?? null,
            ]),
            'links' => MemoryRows::each($memory['links'] ?? null, static fn(array $link): array => [
                'type' => $link['type'] ?? null, 'outgoing' => $link['outgoing'] ?? null,
                'status' => $link['status'] ?? null,
            ] + MemoryRows::memory(is_array($link['other'] ?? null) ? $link['other'] : [])),
            'references' => MemoryRows::each($memory['references'] ?? null, static fn(array $reference): array => [
                'referenceId' => $reference['id'] ?? null, 'address' => $reference['address'] ?? null,
                'smallCopy' => MemoryRows::object($reference['smallCopy'] ?? null),
                'goneAt' => $reference['goneAt'] ?? null, 'brokenAt' => $reference['brokenAt'] ?? null,
            ]),
            'happenedHere' => MemoryRows::each($memory['happenedHere'] ?? null, MemoryRows::memory(...)),
            'happenedHereCount' => $memory['happenedHereCount'] ?? 0,
        ]);
    }
}
