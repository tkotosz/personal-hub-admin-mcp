<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ChangeMemory\ChangeMemory as ChangeMemoryUseCase;
use App\Application\Shared\MemoryFields;
use App\Presentation\Http\Mcp\MoreOperations;
use App\Presentation\Http\Mcp\Tool;

final class ChangeMemory implements Tool, MoreOperations
{
    public function name(): string
    {
        return 'change_memory';
    }

    public function description(): string
    {
        return 'Change a Brain memory of either mind: its title, properties (replacing all of them), when it happened,'
            . ' its aliases and its links. Give only what changes. Each change is one mutation, run in this order:'
            . ' fields, unlink, remove aliases, add aliases, link; the first refusal stops the rest, and the problem '
            . 'says'
            . ' what was done before it, with each action ID (undo_memory_change takes one back). An alias to remove is'
            . ' its ID or its exact text; a link to unlink is named by the other memory and the type, and every link of'
            . ' that type between the two goes. A new link goes from this memory to the other. A field a service leads'
            . ' (an activity\'s title, time and place) is refused. Not idempotent: after an uncertain result read the'
            . ' memory in Brain before trying again.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'memoryId' => BrainSchema::memoryId(),
                'title' => ['type' => 'string', 'minLength' => 1, 'maxLength' => MemoryFields::MAX_TITLE],
                'properties' => [
                    'type' => 'object',
                    'description' => 'Replaces all the memory\'s properties.',
                    'minProperties' => 1,
                ],
                'happenedFrom' => BrainSchema::moment('When it happened; null empties it.', true),
                'happenedTo' => BrainSchema::moment('When it ended; null empties it.', true),
                'addAliases' => BrainSchema::aliases('Other names to add.'),
                'removeAliases' => BrainSchema::aliases('Aliases to remove, by alias ID (owner/<uuid>) or exact text.'),
                'link' => BrainSchema::links('Memories to link this one to.'),
                'unlink' => BrainSchema::links('Memories whose link of that type with this one is removed.'),
            ],
            'required' => ['memoryId'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return BrainSchema::receipt();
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
        return false;
    }

    public function operation(): string
    {
        return 'ChangeMemory';
    }

    public function moreOperations(): array
    {
        return ['AddMemoryAlias', 'RemoveMemoryAlias', 'LinkMemories', 'UnlinkMemories', 'ReadMemoryParts'];
    }

    public function useCase(): string
    {
        return ChangeMemoryUseCase::class;
    }
}
