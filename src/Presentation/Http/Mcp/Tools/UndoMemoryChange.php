<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\UndoMemoryChange\UndoMemoryChange as UndoMemoryChangeUseCase;
use App\Domain\BrainMemoryId;
use App\Presentation\Http\Mcp\Tool;

final class UndoMemoryChange implements Tool
{
    public function name(): string
    {
        return 'undo_memory_change';
    }

    public function description(): string
    {
        return 'Take back one change of the Brain as a whole, by the action ID a change returned. This reverts: it is '
            . 'refused'
            . ' when later actions changed the same rows (undo those first, newest first). The undo is an action of its'
            . ' own, so undoing it brings the change back.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => ['actionId' => ['type' => 'string', 'pattern' => BrainMemoryId::ACTION_PATTERN]],
            'required' => ['actionId'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'undoActionId' => ['type' => 'string'],
                'undone' => [
                    'type' => 'object',
                    'properties' => [
                        'id' => ['type' => 'string'],
                        'madeBy' => ['type' => 'string'],
                        'reason' => ['type' => 'string'],
                        'context' => ['type' => ['string', 'null']],
                        'at' => ['type' => 'string'],
                        'changedRows' => ['type' => 'integer'],
                    ],
                ],
            ],
            'required' => ['undoActionId', 'undone'],
        ];
    }

    public function readOnly(): bool
    {
        return false;
    }

    public function destructive(): bool
    {
        return true;
    }

    public function idempotent(): bool
    {
        return true;
    }

    public function operation(): string
    {
        return 'UndoMemoryChange';
    }

    public function useCase(): string
    {
        return UndoMemoryChangeUseCase::class;
    }
}
