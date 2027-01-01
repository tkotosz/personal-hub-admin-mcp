<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\ChooseTripPlanVersion\ChooseTripPlanVersion as ChooseTripPlanVersionUseCase;
use App\Presentation\Http\Mcp\Tool;

final class ChooseTripPlanVersion implements Tool
{
    public function name(): string
    {
        return 'choose_trip_plan_version';
    }

    public function description(): string
    {
        return 'Say which of its versions a day of a trip goes by, such as where to sleep that night. Only as the '
            . 'owner decides. Versions of other days that go with it are chosen too: days are all days that have '
            . 'versions, each with the place of the chosen one (chosen, counted from 0) and the version number for '
            . 'save_trip_plan_day, which is new where it changed. Tell the owner what else changed. The '
            . 'versions themselves stay and are written with save_trip_plan_day. Do what the notice says.';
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
                    'The place of the version in the day\'s versions, counted from 0.',
                ),
            ],
            'required' => ['tripId', 'dayNumber', 'versionIndex'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'trip' => PlanSchema::trip(),
            'days' => InventorySchema::listOf(PlanSchema::briefDay()),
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
        return true;
    }

    public function operation(): string
    {
        return 'ChooseTripPlanVersion';
    }

    public function useCase(): string
    {
        return ChooseTripPlanVersionUseCase::class;
    }
}
