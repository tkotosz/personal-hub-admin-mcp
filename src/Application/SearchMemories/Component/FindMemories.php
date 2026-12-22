<?php

declare(strict_types=1);

namespace App\Application\SearchMemories\Component;

use App\Application\Shared\BrainPayload;
use App\Application\Shared\MemoryRows;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;
use App\Domain\Reply;

final readonly class FindMemories
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Input $input): Reply|Problem
    {
        $found = BrainPayload::query($this->gateway->execute('SearchMemories', $input->data), 'brainSearch');
        if ($found instanceof Problem) {
            return $found;
        }
        if (
            !is_array($found['hits'] ?? null) || !is_int($found['total'] ?? null)
            || !is_bool($found['meaningSkipped'] ?? null)
        ) {
            return BrainPayload::unconfirmed(false);
        }

        return new Reply([
            'memories' => MemoryRows::each($found['hits'], static fn(array $hit): array => MemoryRows::memory(
                is_array($hit['memory'] ?? null) ? $hit['memory'] : [],
            ) + ['matchedIn' => $hit['matchedIn'] ?? []]),
            'total' => $found['total'],
            'meaningSkipped' => $found['meaningSkipped'],
        ]);
    }
}
