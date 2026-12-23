<?php

declare(strict_types=1);

namespace App\Application\Search\Component;

use App\Application\Shared\BrainPayload;
use App\Application\Shared\MemoryRows;
use App\Application\Shared\Minds;
use App\Domain\Gateway;
use App\Domain\Input;
use App\Domain\Problem;

/**
 * The agent's own memories on the words searched for. They are asked of Brain, as an agent's mind is
 * never in the hub's search index.
 */
final readonly class OwnMind
{
    /** The best few: they stand beside the results, which are the owner's. */
    private const int MOST = 5;

    public function __construct(private Gateway $gateway, private Minds $minds)
    {
    }

    /**
     * Best first; null when they were not looked for (a later page, or a search narrowed to something
     * else than memories) or Brain gave no usable answer: the results are of use without them.
     *
     * @return list<array<string, mixed>>|null
     */
    public function memoriesFor(Input $input): ?array
    {
        if (!self::areAskedFor($input)) {
            return null;
        }
        $found = BrainPayload::query($this->gateway->execute('SearchOwnMind', [
            'words' => $input->data['query'],
            'mind' => $this->minds->inBrain(Minds::OWN),
            'first' => self::MOST,
        ]), 'brainSearch');
        if ($found instanceof Problem || !is_array($found['hits'] ?? null)) {
            return null;
        }

        return MemoryRows::each($found['hits'], static fn(array $hit): array => MemoryRows::memory(
            is_array($hit['memory'] ?? null) ? $hit['memory'] : [],
        ) + ['matchedIn' => $hit['matchedIn'] ?? []]);
    }

    private static function areAskedFor(Input $input): bool
    {
        return !isset($input->data['after'])
            && self::holds($input->data['services'] ?? null, 'brain')
            && self::holds($input->data['types'] ?? null, 'memory');
    }

    /** Whether a filter lets this through: one not given, or empty, lets everything through. */
    private static function holds(mixed $filter, string $value): bool
    {
        return !is_array($filter) || $filter === [] || in_array($value, $filter, true);
    }
}
