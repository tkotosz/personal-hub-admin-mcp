<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\SaveLake\SaveLake as SaveLakeUseCase;
use App\Application\Shared\Trips\PlanInput;
use App\Presentation\Http\Mcp\Tool;

final class SaveLake implements Tool
{
    public function name(): string
    {
        return 'save_lake';
    }

    public function description(): string
    {
        return 'Put a lake on the list of those the owner rides around, or change one. Without lakeId it is a new '
            . 'one and needs name, loopMeters, timeZone and fileId; look with list_lakes first, so that it is not '
            . 'there already. With lakeId it changes what is given and the rest stays. Its shape comes from a GPX '
            . 'file: one or more tracks named shore, each a closed line with water inside, and if there is a way to '
            . 'suggest, tracks named way. Another file replaces both. Take the shore from OpenStreetMap, never from '
            . 'memory, and only the water the loop goes around: where the lake goes on behind a bridge or a road the '
            . 'way uses, cut it there, or no lap is ever found. Send the file to the address from get_upload_url '
            . '(mediaType application/gpx+xml), then put it at trips/lakes/<name>.gpx with move_file; it keeps its '
            . 'id. The answer has the lake with the laps found in all rides. Compare them with what the owner says '
            . 'they rode: when laps are missing or wrong, the shore or loopMeters is most likely wrong. Another '
            . 'file, loopMeters or timeZone finds the laps anew; those the owner said something about stay. When '
            . 'one of these has isOffSite now and had not before, tell the owner: its part of the ride was not found '
            . 'again. text and name are public while the lake is on the public site. Turning that on or off and '
            . 'taking a lake off the list are up to the owner, in Admin.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'lakeId' => LakeSchema::lakeId('From list_lakes. Left out: a new lake.'),
                'name' => InventorySchema::text('Only its name: Mirror Lake.', PlanInput::MAX_NAME),
                'loopMeters' => [
                    'type' => 'number',
                    'exclusiveMinimum' => 0,
                    'maximum' => PlanInput::MAX_NUMBER,
                    'description' => 'How long the way around is, in meters: 42000 for 42 km. A lap is found by it.',
                ],
                'timeZone' => InventorySchema::text('The one its days are in, such as Europe/London.'),
                'text' => LakeSchema::textOrNone('One line for its card and its page, in the owner\'s words. Null '
                    . 'takes it away.'),
                'fileId' => InventorySchema::text('Of the GPX file, from move_file or browse_files.'),
                'spotId' => InventorySchema::text('The place to visit it is, when it is one: from list_spots.'),
                'hasPage' => [
                    'type' => 'boolean',
                    'description' => 'True gives it a page and a card of its own, called Around and its name. False '
                        . 'takes them away, from the public site too. Only as the owner says.',
                ],
            ],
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
        return true;
    }

    public function idempotent(): bool
    {
        return false;
    }

    public function operation(): string
    {
        return 'SaveLake';
    }

    public function useCase(): string
    {
        return SaveLakeUseCase::class;
    }
}
