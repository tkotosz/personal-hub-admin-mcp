<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\AddLap\AddLap as AddLapUseCase;
use App\Application\Shared\Lakes\LakeInput;
use App\Presentation\Http\Mcp\Tool;

final class AddLap implements Tool
{
    public function name(): string
    {
        return 'add_lap';
    }

    public function description(): string
    {
        return 'Add a lap around a lake that the hub did not find, when the owner says it was one: one ride, or the '
            . 'rides of several days in the order they were ridden. Look at the lake with list_lakes first: when '
            . 'the lap is in leftOut, bring it back with change_lap. Find the ids of the rides with search (types: '
            . 'activity): each is the documentId. When several rides could be meant, ask the owner. Of one ride that '
            . 'was longer than the lap only the part around the lake counts, when the hub can tell it. The answer '
            . 'has the lake with its laps. A lap added by mistake is left out with change_lap (isLap false). While '
            . 'the lake is on the public site the lap shows there too. Its photos are chosen by the owner, in Admin.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'lakeId' => LakeSchema::lakeId(),
                'activityIds' => InventorySchema::listOf(InventorySchema::text()) + [
                    'minItems' => 1,
                    'maxItems' => LakeInput::MAX_RIDES,
                    'description' => 'The rides in the order they were ridden.',
                ],
            ],
            'required' => ['lakeId', 'activityIds'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record(['lake' => LakeSchema::whole()]);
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
        return 'AddLap';
    }

    public function useCase(): string
    {
        return AddLapUseCase::class;
    }
}
