<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ListMemories\ListMemories as ListMemoriesUseCase;
use App\Presentation\Http\Mcp\Tool;

final class ListMemories implements Tool
{
    public function name(): string
    {
        return 'list_memories';
    }

    public function description(): string
    {
        return 'List the owner\'s Brain memories of one kind without searching (every topic, every contract): the '
            . 'latest to happen first, those without a time last, paged with the returned cursor. Those in '
            . 'your own mind are not listed: find them with search_memories.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'kind' => BrainSchema::kind(),
                'happenedFrom' => BrainSchema::moment('Only memories not over by then.'),
                'happenedTo' => BrainSchema::moment('Only memories begun by then.'),
                'first' => BrainSchema::first(),
                'after' => BrainSchema::after(),
            ],
            'required' => ['kind'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return BrainSchema::page('memories', BrainSchema::memory(['properties' => ['type' => 'object']]));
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
        return 'ListMemories';
    }

    public function useCase(): string
    {
        return ListMemoriesUseCase::class;
    }
}
