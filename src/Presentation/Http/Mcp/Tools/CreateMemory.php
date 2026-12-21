<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\CreateMemory\CreateMemory as CreateMemoryUseCase;
use App\Application\Shared\MemoryFields;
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
        return 'Make a new Brain memory (an owner memory by default; mind CLAUDE for Claude\'s own know-how about '
            . 'working with the owner).'
            . ' Supply its kind, title and origin (where it came from: experienced it, the owner said so, read it in '
            . 'a mail),'
            . ' and optionally when it happened, its kind\'s properties, other names (aliases) and links to existing '
            . 'memories.'
            . ' The memory is made first, then each alias and link is added one by one and reported: the first '
            . 'refusal stops'
            . ' the rest, and the reply says what was done (with each action ID, to undo it by with '
            . 'undo_memory_change).'
            . ' Search first so that the memory does not exist already. This is not idempotent: a retry makes a '
            . 'second memory,'
            . ' so after an uncertain result check Brain (search) before trying again.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'kind' => ['type' => 'string', 'enum' => MemoryFields::KINDS],
                'title' => ['type' => 'string', 'minLength' => 1, 'maxLength' => MemoryFields::MAX_TITLE],
                'origin' => ['type' => 'string', 'minLength' => 1, 'maxLength' => MemoryFields::MAX_ORIGIN],
                'mind' => [
                    'type' => 'string',
                    'enum' => ['OWNER', 'CLAUDE'],
                    'default' => 'OWNER',
                    'description' => 'OWNER: the owner\'s life (default). CLAUDE: Claude\'s own know-how.',
                ],
                'happenedFrom' => BrainSchema::moment('When it happened, or began: a day or a day and time with its '
                    . 'offset.'),
                'happenedTo' => BrainSchema::moment('When it ended, not before happenedFrom.'),
                'properties' => [
                    'type' => 'object',
                    'description' => 'The kind\'s properties: an activity\'s sport, a person\'s birthday (MM-DD) and '
                        . 'birth_year.',
                    'minProperties' => 1,
                ],
                'aliases' => BrainSchema::aliases('Other names it is found by, each added after the memory is made.'),
                'linkTo' => BrainSchema::links(
                    'Existing memories to link it to, each linked after the memory is made (from the new memory to '
                        . 'that one).'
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
        return ['AddMemoryAlias', 'LinkMemories'];
    }

    public function useCase(): string
    {
        return CreateMemoryUseCase::class;
    }
}
