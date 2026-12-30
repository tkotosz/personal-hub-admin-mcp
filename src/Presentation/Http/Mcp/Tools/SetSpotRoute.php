<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\SetSpotRoute\SetSpotRoute as SetSpotRouteUseCase;
use App\Application\Shared\Spots\SpotInput;
use App\Presentation\Http\Mcp\Tool;

final class SetSpotRoute implements Tool
{
    public function name(): string
    {
        return 'set_spot_route';
    }

    public function description(): string
    {
        return 'Give a saved spot its line on the map, such as the way of a bike ride, from exactly one source, '
            . 'the best one there is. First gpxUrl: the address of a GPX file, on the page about the video or '
            . 'linked from it. Else mapIds: marked routes from find_route. Else stops: the towns it goes '
            . 'through, each from find_on_map, which gives only a rough dashed line (isExact false). Never make '
            . 'up a position. Komoot links do not work, as Komoot\'s rules ask programs to stay away: the owner '
            . 'can export the GPX there and add it on the place\'s card in Admin. The line replaces the one the '
            . 'spot had, and the spot moves to its start: do not replace an exact line by stops unless the owner '
            . 'asks.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'spotId' => InventorySchema::text('From save_spot or list_spots.'),
                'gpxUrl' => InventorySchema::webAddress('The address of the GPX file itself, not of the page.'),
                'mapIds' => InventorySchema::listOf([
                    'type' => 'string',
                    'pattern' => SpotInput::ROUTE_MAP_ID_PATTERN,
                ]) + [
                    'minItems' => 1,
                    'maxItems' => SpotInput::MAX_ROUTE_PARTS,
                    'description' => 'From find_route, in the order they are gone.',
                ],
                'stops' => InventorySchema::listOf(SpotSchema::point()) + [
                    'minItems' => SpotInput::MIN_STOPS,
                    'maxItems' => SpotInput::MAX_STOPS,
                    'description' => 'In the order they are gone, the start first.',
                ],
            ],
            'required' => ['spotId'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record(['spot' => SpotSchema::spot()]);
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
        return 'SetSpotRoute';
    }

    public function useCase(): string
    {
        return SetSpotRouteUseCase::class;
    }
}
