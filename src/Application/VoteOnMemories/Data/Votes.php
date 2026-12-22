<?php

declare(strict_types=1);

namespace App\Application\VoteOnMemories\Data;

/** The votes as the brain takes them, each on a memory of either mind. */
final readonly class Votes
{
    public const int MOST = 50;
    public const int MOST_STARTING = 5;
    public const int LONGEST_REASON = 300;

    /** @param list<array{memoryId: string, up: bool, reason?: string, starting?: int}> $votes */
    public function __construct(public array $votes)
    {
    }
}
