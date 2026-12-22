<?php

declare(strict_types=1);

namespace App\Application\ReadMemory\Component;

use App\Domain\Gateway;
use App\Domain\Reply;

/**
 * The memory was opened: the brain counts that as a small vote (or not, that is its to decide). Only a
 * count: when it fails, the memory is given all the same.
 */
final readonly class CountTheOpening
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Reply $memory): Reply
    {
        if ($memory->data['deletedAt'] === null) {
            $this->gateway->execute('CountMemoryOpening', ['input' => ['memoryId' => $memory->data['memoryId']]]);
        }

        return $memory;
    }
}
