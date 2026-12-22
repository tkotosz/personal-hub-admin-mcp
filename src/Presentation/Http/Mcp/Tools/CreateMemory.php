<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\CreateMemory\Component\PrepareMemory;
use App\Application\CreateMemory\CreateMemory as CreateMemoryUseCase;
use App\Application\Shared\MemoryFields;
use App\Application\Shared\Minds;
use App\Presentation\Http\Mcp\MoreOperations;
use App\Presentation\Http\Mcp\Tool;

final class CreateMemory implements Tool, MoreOperations
{
    public function name(): string
    {
        return 'create_memory';
    }

    public function description(): string
    {
        return 'Make a new Brain memory (in the owner\'s mind by default; mind OWN for your own know-how about '
            . 'working with the owner). Supply its kind, title and origin (where it came from: experienced it, '
            . 'the owner said so, read it in a mail), its text as notes, and optionally when and where it '
            . 'happened, its kind\'s properties, other names (aliases), links to existing memories and '
            . 'references. The memory is made first, then each note, alias, link and reference is added one by '
            . 'one and reported: the first refusal stops the rest, and the reply says what was done (with each '
            . 'action ID, to undo it by with undo_memory_change). Search first (search_memories) so that the '
            . 'memory does not exist already. A web page to find again is a BOOKMARK: its title, and its address '
            . 'as the only reference, without what only tracks who shared it (utm_source, fbclid); a page that a '
            . 'memory has already is refused, naming that memory. This is not idempotent: a retry makes a second '
            . 'memory, so after an uncertain result look for it (list_memory_changes) before trying again.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'kind' => ['type' => 'string', 'enum' => MemoryFields::KINDS_TO_MAKE],
                'title' => ['type' => 'string', 'minLength' => 1, 'maxLength' => MemoryFields::MAX_TITLE],
                'origin' => ['type' => 'string', 'minLength' => 1, 'maxLength' => MemoryFields::MAX_ORIGIN],
                'appliesWhen' => [
                    'type' => 'string',
                    'minLength' => 1,
                    'maxLength' => MemoryFields::MAX_APPLIES_WHEN,
                    'description' => 'When it is worth knowing (work on a project, a visit to a place): shown with it '
                        . 'in the core.',
                ],
                'mind' => [
                    'type' => 'string',
                    'enum' => PrepareMemory::MINDS,
                    'default' => Minds::OWNER,
                    'description' => Minds::DESCRIPTION,
                ],
                'happenedFrom' => BrainSchema::moment('When it happened, or began: a day or a day and time with its '
                    . 'offset.'),
                'happenedTo' => BrainSchema::moment('When it ended, not before happenedFrom.'),
                'happenedIn' => BrainSchema::memoryId() + ['description' => 'The place memory it happened in.'],
                'properties' => [
                    'type' => 'object',
                    'description' => 'The kind\'s properties: an activity\'s sport, a person\'s birthday (MM-DD) and '
                        . 'birth_year.',
                    'minProperties' => 1,
                ],
                'notes' => BrainSchema::texts(
                    'The memory\'s text, in one note or in one per subject.',
                    MemoryFields::MAX_NOTE,
                ),
                'aliases' => BrainSchema::aliases('Other names it is found by, each added after the memory is made.'),
                'linkTo' => BrainSchema::links(
                    'Existing memories to link it to, each linked after the memory is made (from the new memory to '
                        . 'that one).'
                ),
                'references' => BrainSchema::texts(
                    'Where the data itself lives: a web address, or hub://<service>/<id>. An address belongs to one '
                        . 'memory at most.',
                    MemoryFields::MAX_ADDRESS,
                ),
            ],
            'required' => ['kind', 'title', 'origin'],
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
        return false;
    }

    public function idempotent(): bool
    {
        return false;
    }

    public function operation(): string
    {
        return 'CreateMemory';
    }

    public function moreOperations(): array
    {
        return ['FindByAddress', 'AddMemoryNote', 'AddMemoryAlias', 'LinkMemories', 'AddMemoryReference'];
    }

    public function useCase(): string
    {
        return CreateMemoryUseCase::class;
    }
}
