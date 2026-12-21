<?php

declare(strict_types=1);

namespace App\Application\GetContext\Component;

use App\Domain\BrainMemoryId;
use App\Domain\Gateway;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class FindMemory
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(BrainMemoryId $memoryId): Reply|Problem
    {
        $id = $memoryId->asString();
        $result = $this->gateway->execute('GetContext', ['id' => $id]);
        if ($result instanceof Problem) {
            return $result;
        }
        $data = $result->data;
        if (array_key_exists('brainMemory', $data) && $data['brainMemory'] === null) {
            return new Problem('not_found', 'The owner memory could not be found. Verify the memory ID in Brain.');
        }

        $memory = $data['brainMemory'] ?? null;
        if (
            !is_array($memory) || ($memory['id'] ?? null) !== $id || ($memory['mind'] ?? null) !== 'OWNER'
            || !is_string($memory['kind'] ?? null) || !is_string($memory['title'] ?? null)
            || !array_key_exists('deletedAt', $memory)
        ) {
            return new Problem('unavailable', 'Brain did not return a verifiable owner memory.');
        }
        if ($memory['deletedAt'] !== null) {
            return new Problem('not_found', 'The owner memory is deleted. Verify the memory in Brain.');
        }

        return new Reply([
            'memoryId' => $id,
            'kind' => $memory['kind'],
            'title' => $memory['title'],
            'happenedFrom' => $memory['happenedFrom'] ?? null,
            'happenedTo' => $memory['happenedTo'] ?? null,
            'happenedIn' => self::ownerPlace($memory['happenedIn'] ?? null),
        ]);
    }

    /** @return array{memoryId: string, kind: 'PLACE'}|null */
    private static function ownerPlace(mixed $place): ?array
    {
        if (!is_array($place) || ($place['kind'] ?? null) !== 'PLACE' || ($place['deleted'] ?? null) !== false) {
            return null;
        }
        $id = BrainMemoryId::from($place['id'] ?? null);

        return $id instanceof BrainMemoryId ? ['memoryId' => $id->asString(), 'kind' => 'PLACE'] : null;
    }
}
