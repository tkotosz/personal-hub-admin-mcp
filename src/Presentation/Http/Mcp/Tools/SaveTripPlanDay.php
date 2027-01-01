<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\SaveTripPlanDay\SaveTripPlanDay as SaveTripPlanDayUseCase;
use App\Application\Shared\Trips\PlanInput;
use App\Presentation\Http\Mcp\Tool;

final class SaveTripPlanDay implements Tool
{
    public function name(): string
    {
        return 'save_trip_plan_day';
    }

    public function description(): string
    {
        return 'Save one day of a trip\'s plan, whole: what is left out is not in it any more. So read it first '
            . 'with read_trip_plan (dayNumber), change what should change in its day, and give all of it back with '
            . 'the version it was read with. When the day was changed since, nothing is saved and the answer says '
            . 'CHANGED: read it again and make the change in what it is now. What is not given by read_trip_plan '
            . 'is kept: the line and the heights of a way, and the picture of a sight. Of versions, other ways and '
            . 'sights it is kept by their name, so a new name loses it. To give a way another line use '
            . 'draw_trip_plan_day; pictures are added by no tool. To only switch to another version of the day use '
            . 'choose_trip_plan_version. The answer is the day in short, with the version for the next change, or '
            . 'everything that is wrong in it, each with its place (lists count from 0). When it has a notice, do '
            . 'what it says. Never make up a time, a phone number, an address or opening hours: a time that nobody '
            . 'confirmed gets its source, and positions come from find_on_map, not from memory. Show the owner a '
            . 'large change before saving it.'
            . ' ' . PlanSchema::UNITS;
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'tripId' => PlanSchema::tripId(),
                'dayNumber' => PlanSchema::dayNumber(),
                'version' => InventorySchema::between(0, PlanInput::MAX_NUMBER)
                    + ['description' => 'The one read_trip_plan gave the day with; 0 while nothing is planned.'],
                'day' => PlanSchema::day(),
            ],
            'required' => ['tripId', 'dayNumber', 'version', 'day'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'trip' => PlanSchema::trip(),
            'day' => PlanSchema::briefDay(),
            'notice' => PlanSchema::notice(),
        ]);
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
        return 'SaveTripPlanDay';
    }

    public function useCase(): string
    {
        return SaveTripPlanDayUseCase::class;
    }
}
