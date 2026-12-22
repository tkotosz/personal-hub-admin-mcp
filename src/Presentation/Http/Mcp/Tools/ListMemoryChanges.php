<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ListMemoryChanges\ListMemoryChanges as ListMemoryChangesUseCase;
use App\Presentation\Http\Mcp\Tool;

final class ListMemoryChanges implements Tool
{
    public function name(): string
    {
        return 'list_memory_changes';
    }

    public function description(): string
    {
        return 'List what was changed in the Brain, by anyone, the newest first: what each change did, who made '
            . 'it and when. Use it to see whether an uncertain write was made, or to find the actionId '
            . 'undo_memory_change takes, also of a change made in an earlier conversation.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['first' => BrainSchema::first(), 'after' => BrainSchema::after()],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return BrainSchema::page('changes', [
            'type' => 'object',
            'properties' => [
                'actionId' => ['type' => 'string'],
                'what' => ['type' => 'string'],
                'madeBy' => ['type' => 'string'],
                'context' => ['type' => ['string', 'null']],
                'at' => ['type' => 'string'],
                'undoes' => ['type' => ['string', 'null']],
                'undoneBy' => ['type' => ['string', 'null']],
                'changedRows' => ['type' => 'integer'],
            ],
            'required' => ['actionId', 'what', 'madeBy', 'at'],
        ]);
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
        return 'ListMemoryChanges';
    }

    public function useCase(): string
    {
        return ListMemoryChangesUseCase::class;
    }
}
