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
        return 'Save one day of a trip\'s plan, whole: what is left out is not in it any more. A day nothing is '
            . 'planned for has the version 0 and need not be read first. Every other: read it with read_trip_plan '
            . '(dayNumber), change what should change in its day, and give all of it back with its version. The '
            . 'answer is the day in short with its new version, for the next change of it. When the day was changed '
            . 'since it was read, nothing is saved and the answer says CHANGED: read it again and make the change in '
            . 'what it is now. A day that can go two ways has two versions, each with a name and its own times; what '
            . 'they share stands on the day, and a version has a route or a night only where its own differs. A way '
            . 'is drawn from a GPX file in the hub: draw_trip_plan_day says how it gets there; then give its fileId '
            . 'in the route of the day, a version or another way. The places of a way come from that file: give points '
            . 'back as they were read or leave them out, and change them with change_trip_plan_places.'
            . ' What read_trip_plan does not give is kept: the '
            . 'line of a way, the picture of a sight. Of versions, other ways and sights it is kept by their name, '
            . 'so a new name loses it, but not the line of a way that has a fileId. Pictures are added by no tool. '
            . 'Everything wrong in the day is said at once, each with its place (lists count from 0). When the '
            . 'answer has a notice, do what it says. Never make up a time, a phone number, an address or opening '
            . 'hours: a time nobody confirmed gets its source, and positions come from find_on_map or the GPX file, '
            . 'not from memory. Show the owner a large change first.'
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
