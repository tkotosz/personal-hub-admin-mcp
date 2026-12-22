<?php

declare(strict_types=1);

namespace App\Application\GetItem\Component;

use App\Domain\BrainMemoryId;
use App\Domain\Gateway;
use App\Domain\Problem;
use App\Domain\Reply;

/**
 * The memory that points to the item. The item is the answer: when the brain gives none that can be
 * used, the memory is NOT_KNOWN, which is not NONE.
 */
final readonly class FindItsMemory
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Reply $reply): Reply
    {
        $item = $reply->data['item'];
        $id = is_array($item) && is_string($item['id'] ?? null) ? $item['id'] : '';
        $result = $this->gateway->execute('FindItemMemory', ['address' => 'hub://inventory/' . $id]);

        return new Reply($reply->data + ['brainMemory' => self::memory($result)]);
    }

    /** @return array<string, mixed> */
    private static function memory(Reply|Problem $result): array
    {
        if ($result instanceof Problem || !array_key_exists('brainMemoryAt', $result->data)) {
            return self::state('NOT_KNOWN');
        }
        $memory = $result->data['brainMemoryAt'];
        if ($memory === null) {
            return self::state('NONE');
        }
        $id = BrainMemoryId::fromAnyMind(is_array($memory) ? $memory['id'] ?? null : null);
        if (!is_array($memory) || $id instanceof Problem) {
            return self::state('NOT_KNOWN');
        }

        return [
            'state' => ($memory['deletedAt'] ?? null) === null ? 'FOUND' : 'DELETED',
            'memoryId' => $id->asString(),
            'kind' => $memory['kind'] ?? null,
            'title' => $memory['title'] ?? null,
            'adminPath' => '/brain/memories/' . $id->asString(),
        ];
    }

    /** @return array<string, mixed> */
    private static function state(string $state): array
    {
        return ['state' => $state, 'memoryId' => null, 'kind' => null, 'title' => null, 'adminPath' => null];
    }
}
