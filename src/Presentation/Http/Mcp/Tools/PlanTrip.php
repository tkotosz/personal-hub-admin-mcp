<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\PlanTrip\PlanTrip as PlanTripUseCase;
use App\Application\Shared\Trips\PlanInput;
use App\Presentation\Http\Mcp\MoreOperations;
use App\Presentation\Http\Mcp\Tool;

final class PlanTrip implements Tool, MoreOperations
{
    public function name(): string
    {
        return 'plan_trip';
    }

    public function description(): string
    {
        return 'Plan a trip: make one, or change the plan of one as a whole. What is planned for its days is saved '
            . 'after that, with save_trip_plan_day. Without tripId it makes a trip and needs name, from, to and '
            . 'timeZone; look with list_trip_year first, so that it is not there already. Make one when the owner '
            . 'has dates in mind, if only possible ones (areDatesSettled false); what they only dream of is an idea: '
            . 'save_spot with isStarred. ideaIds says which ideas it comes from. An outing on a trail, even of one '
            . 'day, is a trip like every other, with the trailId and stages from list_trails. Dates to fall back on, '
            . 'such as for bad weather, go into otherDates; to take one, give it as from and to. The answer has the '
            . 'trip\'s id: the tripId for its days and their files. With tripId it changes what is given and the '
            . 'rest stays; null takes a text away. Every list is given whole and replaces the one there: to add one '
            . 'to-do, read them with read_trip_plan and give all back, each with its id. When from moves, the days '
            . 'move with it; of a trip that gets shorter the days cut off are kept for when it gets longer. After a '
            . 'change the owner should find again, add a line to log. When the answer has a notice, do what it says. '
            . 'Why something was decided goes into Brain, not here. Never make up a price, a phone number, a date or '
            . 'a place: what is not sure goes into open. Whether the public site names the trip (isOnSite) is set by '
            . 'the owner in Admin; while it does, name and summary are public.'
            . ' ' . PlanSchema::WORDS;
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'tripId' => PlanSchema::tripId('From list_trip_year. Left out: a new trip.'),
                'name' => InventorySchema::text('', PlanInput::MAX_NAME),
                'from' => InventorySchema::day('Its first day.'),
                'to' => InventorySchema::day('Its last day; a trip has at most ' . PlanInput::MAX_DAYS . ' days.'),
                'timeZone' => InventorySchema::text('The one its days and times are in, such as Europe/London.'),
                ...PlanSchema::planFields(),
            ],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'trip' => PlanSchema::trip(),
            'plan' => InventorySchema::orNull(PlanSchema::plan())
                + ['description' => 'Null when nothing of the plan was given: then read it with read_trip_plan.'],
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
        return 'PlanTrip';
    }

    public function moreOperations(): array
    {
        return ['CreateTrip', 'ChangeTrip'];
    }

    public function useCase(): string
    {
        return PlanTripUseCase::class;
    }
}
