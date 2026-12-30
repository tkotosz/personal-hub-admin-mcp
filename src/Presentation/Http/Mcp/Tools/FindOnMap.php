<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\FindOnMap\FindOnMap as FindOnMapUseCase;
use App\Application\Shared\Spots\SpotInput;
use App\Presentation\Http\Mcp\Tool;

final class FindOnMap implements Tool
{
    public function name(): string
    {
        return 'find_on_map';
    }

    public function description(): string
    {
        return 'Look up where a place is in OpenStreetMap: at most ten matches, the best first, each with its '
            . 'real position and its mapId. Take both from here for save_spot: a position is never given from '
            . 'memory. Add the town or the country to the query, and check fullName and type, since many places '
            . 'share a name. When nothing is found, try the local name. Call it once at a time: the map allows '
            . 'one search a second. savedAs is the spot it is saved as already, null when it is new.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'query' => InventorySchema::text(
                    'The name with the town or the country: Heron Falls, Riverton.',
                    SpotInput::MAX_QUERY,
                ),
                'countryCode' => SpotSchema::countryCode('Only places in this country, such as IS.'),
            ],
            'required' => ['query'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        $text = InventorySchema::textOrNull();
        $number = SpotSchema::numberOrNull();

        return InventorySchema::record(['places' => InventorySchema::listOf(InventorySchema::record([
            'mapId' => $text,
            'name' => $text,
            'fullName' => $text,
            'type' => $text + ['description' => 'What the map says it is, such as waterfall.'],
            'latitude' => $number,
            'longitude' => $number,
            'countryCode' => $text,
            'savedAs' => ['anyOf' => [SpotSchema::namedSpot(), ['type' => 'null']]],
        ]))]);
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
        return 'FindOnMap';
    }

    public function useCase(): string
    {
        return FindOnMapUseCase::class;
    }
}
