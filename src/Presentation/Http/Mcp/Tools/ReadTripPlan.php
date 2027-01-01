<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ReadTripPlan\ReadTripPlan as ReadTripPlanUseCase;
use App\Presentation\Http\Mcp\Tool;

final class ReadTripPlan implements Tool
{
    public function name(): string
    {
        return 'read_trip_plan';
    }

    public function description(): string
    {
        return 'What is planned for one trip. Without dayNumber: the plan as a whole (to-dos, open questions, '
            . 'tickets, packing, weather, days off, other dates, log) and its days in short. With dayNumber: that '
            . 'day whole, with its times, ways, night, points along the way, sights and what to do when it falls '
            . 'through, in the shape save_trip_plan_day takes, and the version to give back with it: a number that '
            . 'goes up with every change of the day. What is left out is not known or not planned. versions is '
            . 'something else: the ways the day can go. The plan is the one at the place chosen, counted from 0. A '
            . 'way\'s line and heights and the pictures of sights are never given: isDrawn says whether the day\'s '
            . 'own way has a line, drawnVersions which versions have one of their own. A time with a source or a '
            . 'doubt is not confirmed: say so when you tell it.'
            . ' ' . PlanSchema::UNITS;
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'tripId' => PlanSchema::tripId(),
                'dayNumber' => PlanSchema::dayNumber('The day to read whole; 1 is the first day of the trip.'),
            ],
            'required' => ['tripId'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'trip' => PlanSchema::measuredTrip(),
                'timeZone' => InventorySchema::textOrNull(),
                'plan' => PlanSchema::plan() + ['description' => 'Only without a dayNumber, as the days.'],
                'days' => InventorySchema::listOf(PlanSchema::briefDay()),
                'dayNumber' => InventorySchema::numberOrNull()
                    + ['description' => 'This and what follows only with a dayNumber.'],
                'date' => InventorySchema::textOrNull(),
                'version' => InventorySchema::numberOrNull()
                    + ['description' => 'For save_trip_plan_day; 0 while nothing is planned.'],
                'isDrawn' => ['type' => 'boolean'],
                'drawnVersions' => InventorySchema::listOf(['type' => 'integer']),
                'day' => ['type' => 'object', 'description' => 'In the shape save_trip_plan_day takes.'],
            ],
            'required' => ['trip', 'timeZone'],
        ];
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
        return 'ReadTripPlan';
    }

    public function useCase(): string
    {
        return ReadTripPlanUseCase::class;
    }
}
