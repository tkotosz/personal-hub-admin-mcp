<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\Shared\Spots\SpotInput;
use App\Application\SpotsNear\SpotsNear as SpotsNearUseCase;
use App\Presentation\Http\Mcp\Tool;

final class SpotsNear implements Tool
{
    public function name(): string
    {
        return 'spots_near';
    }

    public function description(): string
    {
        return 'The ideas (saved places and routes) near one of them, the nearest first. For questions like "what '
            . 'can be combined with this ride?". meters is how far apart they are where they are nearest, from '
            . 'line to line, or to the point of a spot without a line; 0 when they cross. alongMeters is how far '
            . 'along the route of the spot asked about that is, alongSpotMeters how far along the route of the '
            . 'other one; null for one that has no route. A distance to or from a route that is not exact '
            . '(isExact false) is rough: say so.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'spotId' => InventorySchema::text('From list_spots.'),
                'withinMeters' => [
                    'type' => 'number',
                    'minimum' => 0,
                    'maximum' => SpotInput::MAX_WITHIN_METERS,
                    'default' => SpotInput::WITHIN_METERS,
                ],
            ],
            'required' => ['spotId'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        $number = SpotSchema::numberOrNull();

        return InventorySchema::record([
            'spot' => SpotSchema::spot() + ['description' => 'The one asked about.'],
            'near' => InventorySchema::listOf(InventorySchema::record([
                'spot' => ['anyOf' => [SpotSchema::spot(), ['type' => 'null']]],
                'meters' => $number,
                'alongMeters' => $number,
                'alongSpotMeters' => $number,
            ])),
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
        return 'SpotsNear';
    }

    public function useCase(): string
    {
        return SpotsNearUseCase::class;
    }
}
