<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\DrawTripPlanDay\DrawTripPlanDay as DrawTripPlanDayUseCase;
use App\Presentation\Http\Mcp\Tool;

final class DrawTripPlanDay implements Tool
{
    public function name(): string
    {
        return 'draw_trip_plan_day';
    }

    public function description(): string
    {
        return 'Give a day of a trip\'s plan its way on the map, from a GPX file in the hub\'s '
            . 'files: its line, heights, distance, climbing and places, in place of those there. The file itself is '
            . 'kept with the day, and the one for Garmin is made from it when it is downloaded. ' . PlanSchema::GPX
            . ' With versionIndex it is the way of that version only. The file has to be in the hub\'s folder trips/. '
            . 'A new one: send it to the address from get_upload_url (mediaType application/gpx+xml); the answer to '
            . 'that has its id. Then put it there with move_file, such as trips/<tripId>/day-3.gpx; it keeps its id. '
            . 'One that is there already is found with browse_files (path trips). Each day, and each version with a '
            . 'way of its own, has its own file, and every point of its track needs a height. When you save the day '
            . 'with save_trip_plan_day anyway, give the fileId in its route there: that draws it as well, and this '
            . 'tool is not needed. The towns and facts of the way stay, and the alongMeters of towns and times may '
            . 'then be wrong: look at them with read_trip_plan. To add, change or remove a place on the way there '
            . 'is, use change_trip_plan_places. The answer is the day in short, with its new version: the one you '
            . 'read before no longer saves it.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'tripId' => PlanSchema::tripId(),
                'dayNumber' => PlanSchema::dayNumber(),
                'versionIndex' => PlanSchema::versionIndex(
                    'The place of a version of the day, counted from 0. Left out: the day\'s own way.',
                ),
                'fileId' => InventorySchema::text('Of the GPX file, from move_file or browse_files.'),
            ],
            'required' => ['tripId', 'dayNumber', 'fileId'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record(['trip' => PlanSchema::trip(), 'day' => PlanSchema::briefDay()]);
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
        return 'DrawTripPlanDay';
    }

    public function useCase(): string
    {
        return DrawTripPlanDayUseCase::class;
    }
}
