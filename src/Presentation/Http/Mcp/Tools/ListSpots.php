<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ListSpots\ListSpots as ListSpotsUseCase;
use App\Presentation\Http\Mcp\Tool;

final class ListSpots implements Tool
{
    public function name(): string
    {
        return 'list_spots';
    }

    public function description(): string
    {
        return 'The owner\'s ideas: the places and routes they want to go to, the one saved last first, each with '
            . 'its note and the links that showed it. For questions like "what did I want to see in Iceland" and '
            . 'for planning a trip. isStarred marks those the owner really dreams of ("Someday"): starred true '
            . 'gives only these. Without filters it gives those still to visit; been true gives those the owner '
            . 'was at, all true gives both. text is looked for in the names, the notes and the titles of the '
            . 'links. An idea becomes a trip with plan_trip (ideaIds).';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'been' => ['type' => 'boolean', 'default' => false],
                'all' => [
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'True: still to visit or not; been does not count then.',
                ],
                'starred' => [
                    'type' => 'boolean',
                    'description' => 'True: only those with a star, false: only those without. Left out: both.',
                ],
                'countryCode' => SpotSchema::countryCode(),
                'kind' => SpotSchema::kind(),
                'text' => InventorySchema::text(),
            ],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record(['spots' => InventorySchema::listOf(SpotSchema::spot())]);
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
        return 'ListSpots';
    }

    public function useCase(): string
    {
        return ListSpotsUseCase::class;
    }
}
