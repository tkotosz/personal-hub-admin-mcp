<?php

declare(strict_types=1);

namespace App\Application\VoteOnMemories\Component;

use App\Application\Shared\BrainPayload;
use App\Application\Shared\MemoryRows;
use App\Application\VoteOnMemories\Data\Votes;
use App\Domain\Gateway;
use App\Domain\Problem;
use App\Domain\Reply;

/** The votes cast at once. The brain counts each on its own, so some can count while others are refused. */
final readonly class CastVotes
{
    public function __construct(private Gateway $gateway)
    {
    }

    public function __invoke(Votes $votes): Reply|Problem
    {
        $result = $this->gateway->execute('VoteOnMemories', ['input' => ['votes' => $votes->votes]]);
        if ($result instanceof Problem) {
            return $result;
        }
        $payload = $result->data['voteOnBrainMemories'] ?? null;
        if (
            !is_array($payload) || !is_array($payload['counted'] ?? null) || !is_array($payload['userErrors'] ?? null)
        ) {
            return BrainPayload::unconfirmed(true);
        }
        $refused = [];
        foreach ($payload['userErrors'] as $error) {
            $refusal = BrainPayload::refusal($error);
            $memory = $votes->votes[self::index($error)]['memoryId'] ?? null;
            if ($memory === null) {
                return $refusal; // about all of them: none was counted
            }
            $refused[] = ['memoryId' => $memory, 'why' => $refusal->message];
        }

        return new Reply([
            'counted' => MemoryRows::each($payload['counted'], static fn(array $counted): array => [
                'memoryId' => $counted['memoryId'] ?? null,
                'score' => $counted['score'] ?? null,
                'inTheCore' => ($counted['inCore'] ?? null) === true,
            ]),
            'refused' => $refused,
        ]);
    }

    /** Which vote an error is about: its path is input, votes, the vote's place, and maybe a field; -1 for none. */
    private static function index(mixed $error): int
    {
        $path = is_array($error) && is_array($error['path'] ?? null) ? $error['path'] : [];
        $place = $path[2] ?? null;

        return ($path[1] ?? null) === 'votes' && is_string($place) && ctype_digit($place) ? (int) $place : -1;
    }
}
