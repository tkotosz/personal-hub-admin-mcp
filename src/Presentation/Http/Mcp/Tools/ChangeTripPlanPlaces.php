<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ChangeTripPlanPlaces\ChangeTripPlanPlaces as ChangeTripPlanPlacesUseCase;
use App\Application\Shared\Trips\PlanInput;
use App\Presentation\Http\Mcp\Tool;

final class ChangeTripPlanPlaces implements Tool
{
    public function name(): string
    {
        return 'change_trip_plan_places';
    }

    public function description(): string
    {
        return 'Add, change or remove places on the way of a planned day: water, shops, sights, campsites. They are in '
            . 'the GPX file of the way and nowhere else, so this makes a new version of that file, which the page, the '
            . 'guests and both downloads then have. The old file stays in the hub. Read the day first with '
            . 'read_trip_plan (dayNumber) and give its version. A place is named by its name as read_trip_plan has it '
            . 'in points, or as the sight it is; with alongMeters when several have that name. Left out in change: it '
            . 'stays. An empty note, opening or url takes that away. Give the real position, never one moved onto the '
            . 'way: how far along and how far off it is gets worked out, and the download for Garmin puts the places '
            . 'onto the track by itself. Positions come from find_on_map, never from memory; for an area such as a '
            . 'campsite take a point inside it. Do not write distances from the way into names or notes. Everything '
            . 'wrong is said at once, and then nothing is changed. The answer is the day in short, with its new '
            . 'version: the one you read before no longer saves it. A way without a file that says where its places '
            . 'are is refused with NO_FILE. Another line for the day is draw_trip_plan_day.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        $named = [
            'name' => InventorySchema::text('As the plan has it now.'),
            'alongMeters' => PlanSchema::meters('About where it is. Needed when several places have the name.'),
        ];

        return [
            'type' => 'object',
            'properties' => [
                'tripId' => PlanSchema::tripId(),
                'dayNumber' => PlanSchema::dayNumber(),
                'version' => InventorySchema::between(0, PlanInput::MAX_NUMBER)
                    + ['description' => 'The one read_trip_plan gave the day with.'],
                'versionIndex' => PlanSchema::versionIndex('For the way of one of the day\'s versions: its place '
                    . 'there, counted from 0. Left out, as otherWayIndex: the day\'s own way.'),
                'otherWayIndex' => PlanSchema::versionIndex('For one of its otherWays: its place there, from 0.'),
                'add' => InventorySchema::listOf(InventorySchema::given([
                    'name' => InventorySchema::text('What it is called, without its kind in front.'),
                    'alongMeters' => PlanSchema::meters('Only when the way passes it more than once: about where it '
                        . 'is meant. Left out: the first time.'),
                ] + PlanSchema::placeFields(), ['name', 'kind', 'latitude', 'longitude'])),
                'change' => InventorySchema::listOf(InventorySchema::given(
                    $named + ['newName' => InventorySchema::text()] + PlanSchema::placeFields(),
                    ['name'],
                )),
                'remove' => InventorySchema::listOf(InventorySchema::given($named, ['name'])),
            ],
            'required' => ['tripId', 'dayNumber', 'version'],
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
        return false;
    }

    public function operation(): string
    {
        return 'ChangeTripPlanPlaces';
    }

    public function useCase(): string
    {
        return ChangeTripPlanPlacesUseCase::class;
    }
}
