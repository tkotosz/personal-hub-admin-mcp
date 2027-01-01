<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ListTripYear\ListTripYear as ListTripYearUseCase;
use App\Application\Shared\Trips\PlanInput;
use App\Presentation\Http\Mcp\Tool;

final class ListTripYear implements Tool
{
    public function name(): string
    {
        return 'list_trip_year';
    }

    public function description(): string
    {
        return 'The owner\'s trips that have a day in a year, planned, under way and finished, in the order of '
            . 'their days, with what is still to do for them and the days off work. Start here for anything about '
            . 'a trip: what is planned, what is due next, how many days off are left, when a weekend is free. '
            . 'areDatesSettled false: the dates are only a possibility. todos are those not done of all trips that '
            . 'are not over, the earliest first, those without a day last; isHard: missing it breaks the plan. '
            . 'daysOff.planned counts the days off of all trips in that year, settled or not; the allowance is set '
            . 'by the owner in Admin. Left out: not known. A trip that is only wished for is an idea: list_spots '
            . 'with starred. A long way done in many outings is a trail: list_trails. For what '
            . 'is planned for one trip use read_trip_plan.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'year' => InventorySchema::between(PlanInput::FIRST_YEAR, PlanInput::LAST_YEAR),
            ],
            'required' => ['year'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        $text = InventorySchema::textOrNull();
        $number = InventorySchema::numberOrNull();

        return InventorySchema::record([
            'year' => $number,
            'trips' => InventorySchema::listOf(PlanSchema::yearTrip()),
            'todos' => InventorySchema::listOf([
                'type' => 'object',
                'properties' => [
                    'tripId' => $text,
                    'trip' => $text,
                    'id' => $text,
                    'what' => $text,
                    'note' => $text,
                    'due' => $text,
                    'dueText' => $text,
                    'isHard' => ['type' => 'boolean'],
                    'phone' => $text,
                ],
            ]),
            'daysOff' => InventorySchema::record(['allowance' => $number, 'planned' => $number, 'left' => $number]),
            'adminPath' => $text,
        ]);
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
        return 'ListTripYear';
    }

    public function useCase(): string
    {
        return ListTripYearUseCase::class;
    }
}
