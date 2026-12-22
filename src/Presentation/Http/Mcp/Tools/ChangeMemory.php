<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ChangeMemory\ChangeMemory as ChangeMemoryUseCase;
use App\Application\Shared\MemoryFields;
use App\Domain\BrainMemoryId;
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
        return 'Change a Brain memory of either mind: its title, when it applies, properties (replacing all of them), '
            . 'when and where it happened, its notes, aliases, links and references. Give only what '
            . 'changes; a new note '
            . 'is added with remember. Each change is one mutation, run in this order: fields, unlink, remove '
            . 'aliases, references and notes, change notes, add aliases, link, add references; the first '
            . 'refusal stops the rest, and the problem says what was done before it, with each action ID '
            . '(undo_memory_change takes one back). What is not on the memory is refused before anything '
            . 'changes. An alias to remove is its ID or its exact text, a reference its ID or its address, a '
            . 'note its ID as read_memory gives it; a link to unlink is named by the other memory and the type, '
            . 'and every link of that type between the two goes. A new link goes from this memory to the other. '
            . 'A field a service leads (an activity\'s title, time and place) is refused. The text of a '
            . 'rule or a skill is changed with save_guidance. Not idempotent: after an uncertain result read '
            . 'the memory (read_memory) before trying again.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'memoryId' => BrainSchema::memoryId(),
                'title' => ['type' => 'string', 'minLength' => 1, 'maxLength' => MemoryFields::MAX_TITLE],
                'appliesWhen' => [
                    'type' => ['string', 'null'],
                    'minLength' => 1,
                    'maxLength' => MemoryFields::MAX_APPLIES_WHEN,
                    'description' => 'When it is worth knowing; null empties it.',
                ],
                'properties' => [
                    'type' => 'object',
                    'description' => 'Replaces all the memory\'s properties.',
                    'minProperties' => 1,
                ],
                'happenedFrom' => BrainSchema::moment('When it happened; null empties it.', true),
                'happenedTo' => BrainSchema::moment('When it ended; null empties it.', true),
                'happenedIn' => [
                    'type' => ['string', 'null'],
                    'pattern' => BrainMemoryId::ANY_PATTERN,
                    'description' => 'The place memory it happened in; null empties it.',
                ],
                'changeNotes' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'noteId' => BrainSchema::memoryId(),
                            'text' => ['type' => 'string', 'minLength' => 1, 'maxLength' => MemoryFields::MAX_NOTE],
                        ],
                        'required' => ['noteId', 'text'],
                        'additionalProperties' => false,
                    ],
                    'maxItems' => MemoryFields::MAX_ITEMS,
                    'description' => 'Notes to rewrite: text replaces the whole note.',
                ],
                'removeNotes' => [
                    'type' => 'array',
                    'items' => BrainSchema::memoryId(),
                    'maxItems' => MemoryFields::MAX_ITEMS,
                    'description' => 'Notes to remove, by note ID.',
                ],
                'addAliases' => BrainSchema::aliases('Other names to add.'),
                'removeAliases' => BrainSchema::aliases('Aliases to remove, by alias ID (owner/<uuid>) or exact text.'),
                'link' => BrainSchema::links('Memories to link this one to.'),
                'unlink' => BrainSchema::links('Memories whose link of that type with this one is removed.'),
                'addReferences' => BrainSchema::texts(
                    'Addresses to add: a web address, or hub://<service>/<id>.',
                    MemoryFields::MAX_ADDRESS,
                ),
                'removeReferences' => BrainSchema::texts(
                    'References to remove, by reference ID or exact address.',
                    MemoryFields::MAX_ADDRESS,
                ),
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
        return [
            'ReadMemoryParts', 'UnlinkMemories', 'RemoveMemoryAlias', 'RemoveMemoryReference', 'RemoveMemoryNote',
            'ChangeMemoryNote', 'AddMemoryAlias', 'LinkMemories', 'AddMemoryReference',
        ];
    }

    public function useCase(): string
    {
        return ChangeMemoryUseCase::class;
    }
}
