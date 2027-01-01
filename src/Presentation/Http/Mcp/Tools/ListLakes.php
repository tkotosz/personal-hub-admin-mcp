<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ListLakes\ListLakes as ListLakesUseCase;
use App\Presentation\Http\Mcp\Tool;

final class ListLakes implements Tool
{
    public function name(): string
    {
        return 'list_lakes';
    }

    public function description(): string
    {
        return 'The lakes the owner rides around by bike: one list, each lake with how often they did and how fast. '
            . 'Without lakeId all of them in short, the longest loop first; with it that one whole, with its laps and '
            . 'with those the owner said were none (leftOut). The hub finds the laps in the rides by itself, also '
            . 'each time this is asked: nothing has to be started. Repeat sums, never add laps up. A lap that was '
            . 'only a part of a longer ride (rideMeters) never counts as the fastest. To correct what was found: '
            . 'add_lap for a lap that is missing, change_lap for one that was none, needs a title or is not to be '
            . 'the fastest. save_lake puts another lake on the list. Whether the list or the page of a lake is on '
            . 'the public site, which photos a lap shows and taking a lake off the list are up to the owner, in '
            . 'Admin at adminPath: no tool does it.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'lakeId' => LakeSchema::lakeId('To read one whole.'),
            ],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        $text = InventorySchema::textOrNull();

        return InventorySchema::record([
            'list' => InventorySchema::orNull(InventorySchema::record([
                'title' => $text,
                'text' => $text + ['description' => 'The line under its title.'],
                'isOnSite' => [
                    'type' => ['boolean', 'null'],
                    'description' => 'The list is on the owner\'s public site.',
                ],
                'adminPath' => $text,
                'lakes' => InventorySchema::listOf(LakeSchema::short()),
            ])),
            'lake' => InventorySchema::orNull(LakeSchema::whole()),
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
        return 'ListLakes';
    }

    public function useCase(): string
    {
        return ListLakesUseCase::class;
    }
}
