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
        return 'Give a day of a trip\'s plan its way on the map, from a GPX file in the hub\'s files: its line, '
            . 'heights, distance and climbing, in place of those there. The file itself is kept with the day, for '
            . 'the bike computer. With versionIndex it is the way of that version only. The towns, points and '
            . 'facts of the way stay, and their alongMeters may then be wrong: look at them with read_trip_plan. '
            . 'The file has to be in the folder trips/: send it with get_upload_url and put it there with '
            . 'move_file, such as trips/<tripId>/day-3.gpx. Draw each day from its own file. The answer is the day '
            . 'in short, with its new version.';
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
