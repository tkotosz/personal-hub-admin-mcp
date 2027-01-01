<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\SaveSpot\SaveSpot as SaveSpotUseCase;
use App\Application\Shared\Spots\SpotInput;
use App\Presentation\Http\Mcp\Tool;

final class SaveSpot implements Tool
{
    public function name(): string
    {
        return 'save_spot';
    }

    public function description(): string
    {
        return 'Save an idea: a place the owner wants to visit, with the video, post or page that showed it. Use it '
            . 'when the owner sends such a link or names such a place. First find out where it is (the title, the '
            . 'description, what the owner says, a screenshot) and look it up with find_on_map. When it is not '
            . 'sure which place it is, ask the owner and save nothing. A video with several places is one call '
            . 'per place, with the same link. A ride or a hike is one spot of kind ROUTE, placed at its start; '
            . 'then give it its line with set_spot_route. The same place sent again gets the new link and stays '
            . 'one spot. outcome is CREATED, ADDED (it was there and got something new), UNCHANGED or SIMILAR: then '
            . 'nothing was saved, as it may be one of similar. When it is clear which it is, call again with '
            . 'addTo, or with isAnother when it is none of them; else ask the owner. Give the owner the link to '
            . 'the spot (adminPath).';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'name' => InventorySchema::text('What the place is called, not the title of the video.'),
                'kind' => SpotSchema::kind(' OTHER when none of them fits.'),
                ...SpotSchema::position(),
                'mapId' => [
                    'type' => 'string',
                    'pattern' => SpotInput::MAP_ID_PATTERN,
                    'description' => 'From find_on_map, with the position. Left out when the map does not know it.',
                ],
                'countryCode' => SpotSchema::countryCode('From find_on_map. Left out: worked out from the position.'),
                'note' => InventorySchema::text(
                    'Why it looked good or what to know, in a line or two. A spot that has a note keeps its own.',
                    SpotInput::MAX_NOTE,
                ),
                'isStarred' => [
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'True: the owner really dreams of it. Only when they say so. On an idea that is '
                        . 'there already true stars it, false changes nothing.',
                ],
                'references' => InventorySchema::listOf(SpotSchema::referenceGiven())
                    + ['maxItems' => SpotInput::MAX_REFERENCES],
                'addTo' => InventorySchema::text('The id of the spot it is, when that is known.'),
                'isAnother' => [
                    'type' => 'boolean',
                    'description' => 'True: it is none of the similar ones. Only after the outcome SIMILAR.',
                ],
            ],
            'required' => ['name', 'kind', 'latitude', 'longitude'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'outcome' => InventorySchema::textOrNull(),
            'spot' => ['anyOf' => [SpotSchema::spot(), ['type' => 'null']]],
            'similar' => InventorySchema::listOf(SpotSchema::spot())
                + ['description' => 'The nearest first; only with the outcome SIMILAR.'],
        ]);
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
        return 'SaveSpot';
    }

    public function useCase(): string
    {
        return SaveSpotUseCase::class;
    }
}
