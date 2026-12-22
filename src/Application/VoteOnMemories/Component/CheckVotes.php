<?php

declare(strict_types=1);

namespace App\Application\VoteOnMemories\Component;

use App\Application\Shared\MemoryFields;
use App\Application\VoteOnMemories\Data\Votes;
use App\Domain\BrainMemoryId;
use App\Domain\Input;
use App\Domain\Problem;

/** The votes read from what was asked: one that is not valid stops them all, before the brain is asked. */
final readonly class CheckVotes
{
    public function __invoke(Input $input): Votes|Problem
    {
        $asked = $input->data['votes'] ?? null;
        if (!is_array($asked) || $asked === [] || count($asked) > Votes::MOST) {
            return new Problem('invalid_input', 'Give 1 to ' . Votes::MOST . ' votes.');
        }
        $votes = [];
        foreach ($asked as $one) {
            $vote = self::vote(is_array($one) ? $one : []);
            if ($vote instanceof Problem) {
                return $vote;
            }
            $votes[] = $vote;
        }

        return new Votes($votes);
    }

    /**
     * @param array<mixed> $asked
     * @return array{memoryId: string, up: bool, reason?: string, starting?: int}|Problem
     */
    private static function vote(array $asked): array|Problem
    {
        $memory = BrainMemoryId::fromAnyMind($asked['memoryId'] ?? null);
        if ($memory instanceof Problem) {
            return $memory;
        }
        if (!in_array($asked['vote'] ?? null, ['UP', 'DOWN'], true)) {
            return new Problem('invalid_input', 'vote must be UP or DOWN.');
        }
        $vote = ['memoryId' => $memory->asString(), 'up' => $asked['vote'] === 'UP'];
        if (isset($asked['reason'])) {
            $reason = MemoryFields::text($asked['reason'], 'reason', Votes::LONGEST_REASON);
            if ($reason instanceof Problem) {
                return $reason;
            }
            $vote['reason'] = $reason;
        }
        if (isset($asked['startingVotes'])) {
            $starting = $asked['startingVotes'];
            if (!is_int($starting) || $starting < 1 || $starting > Votes::MOST_STARTING) {
                return new Problem('invalid_input', 'startingVotes must be 1 to ' . Votes::MOST_STARTING . '.');
            }
            $vote['starting'] = $starting;
        }

        return $vote;
    }
}
