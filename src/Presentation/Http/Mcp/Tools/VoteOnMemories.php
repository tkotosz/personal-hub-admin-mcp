<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\VoteOnMemories\Data\Votes;
use App\Application\VoteOnMemories\VoteOnMemories as VoteOnMemoriesUseCase;
use App\Presentation\Http\Mcp\Tool;

final class VoteOnMemories implements Tool
{
    public function name(): string
    {
        return 'vote_on_memories';
    }

    public function description(): string
    {
        return 'Vote on Brain memories, several at once: UP for one that helped with the work (from the knowledge of '
            . 'load_mind, or found), DOWN for one that was given or found and did not help. The memories with the '
            . 'highest scores are the core: the knowledge every conversation starts with. Vote before you finish, '
            . 'on what really mattered, and not for having been loaded; a short reason tells the owner why. A '
            . 'memory that is wrong or old is no DOWN: change it with change_memory. Votes fade (half after 60 '
            . 'days). One vote per memory and day: another one replaces it. The owner\'s votes count three times '
            . 'yours. startingVotes (1 to 5, with UP) is only for a memory moved in from elsewhere that nobody has '
            . 'voted on: how much it mattered there. Rules, skills, mail and memories made from mail can\'t be in '
            . 'the core: a vote on one is in refused, with why; the others count.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'votes' => [
                    'type' => 'array',
                    'minItems' => 1,
                    'maxItems' => Votes::MOST,
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'memoryId' => BrainSchema::memoryId(),
                            'vote' => ['type' => 'string', 'enum' => ['UP', 'DOWN']],
                            'reason' => [
                                'type' => 'string',
                                'minLength' => 1,
                                'maxLength' => Votes::LONGEST_REASON,
                                'description' => 'What it helped with, or why not, in a few words.',
                            ],
                            'startingVotes' => [
                                'type' => 'integer', 'minimum' => 1, 'maximum' => Votes::MOST_STARTING,
                            ],
                        ],
                        'required' => ['memoryId', 'vote'],
                        'additionalProperties' => false,
                    ],
                ],
            ],
            'required' => ['votes'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'counted' => BrainSchema::listOf([
                    'memoryId' => BrainSchema::memoryId(),
                    'score' => ['type' => 'number'],
                    'inTheCore' => ['type' => 'boolean'],
                ]),
                'refused' => BrainSchema::listOf([
                    'memoryId' => BrainSchema::memoryId(),
                    'why' => ['type' => 'string'],
                ]),
            ],
            'required' => ['counted', 'refused'],
        ];
    }

    public function readOnly(): bool
    {
        return false;
    }

    public function destructive(): bool
    {
        return false;
    }

    public function idempotent(): bool
    {
        return true;
    }

    public function operation(): string
    {
        return 'VoteOnMemories';
    }

    public function useCase(): string
    {
        return VoteOnMemoriesUseCase::class;
    }
}
