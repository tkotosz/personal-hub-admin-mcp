<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\SearchMemories\Component\CheckSearch;
use App\Application\SearchMemories\SearchMemories as SearchMemoriesUseCase;
use App\Application\Shared\Minds;
use App\Presentation\Http\Mcp\Tool;

final class SearchMemories implements Tool
{
    public function name(): string
    {
        return 'search_memories';
    }

    public function description(): string
    {
        return 'Find Brain memories by words and by meaning: a question finds what answers it, in another '
            . 'language too. Looks in the owner\'s mind and in your own unless mind says otherwise, in titles, '
            . 'aliases, notes and evidence, best first. Prefer it to search when a memory is what you look for; '
            . 'search covers every hub service, by words only. meaningSkipped true: only words were used, so try '
            . 'again a little later when nothing fits. read_memory gives a hit in full.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'words' => ['type' => 'string', 'minLength' => 1, 'maxLength' => CheckSearch::MAX_WORDS],
                'mind' => [
                    'type' => 'string',
                    'enum' => CheckSearch::MINDS,
                    'default' => Minds::ALL,
                    'description' => Minds::DESCRIPTION,
                ],
                'kind' => BrainSchema::kind(),
                'happenedFrom' => BrainSchema::moment('Only memories that happened from then on.'),
                'happenedTo' => BrainSchema::moment('Only memories that happened until then.'),
                'deleted' => [
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Look among the deleted memories instead.',
                ],
                'first' => BrainSchema::first(),
            ],
            'required' => ['words'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'memories' => [
                    'type' => 'array',
                    'items' => BrainSchema::memory([
                        'matchedIn' => ['type' => 'array', 'items' => ['type' => 'string']],
                    ]),
                ],
                'total' => ['type' => 'integer'],
                'meaningSkipped' => ['type' => 'boolean'],
            ],
            'required' => ['memories', 'total', 'meaningSkipped'],
        ];
    }

    public function readOnly(): bool
    {
        return true;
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
        return 'SearchMemories';
    }

    public function useCase(): string
    {
        return SearchMemoriesUseCase::class;
    }
}
