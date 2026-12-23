<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\GetFoodDays\GetFoodDays as GetFoodDaysUseCase;
use App\Presentation\Http\Mcp\Tool;

final class GetFoodDays implements Tool
{
    public function name(): string
    {
        return 'get_food_days';
    }

    public function description(): string
    {
        return 'What the owner ate, day by day: each meal with its calories, and the lunch ordered from Teletál '
            . '(also for days to come: what is for lunch). A lunch that was ordered counts by itself, one portion '
            . 'of each dish, until something else is told. missingMeals are those nobody told of yet, so the day '
            . 'had more than eaten says: never call such a day a light one. A null is not known, never zero. All '
            . 'of it is an estimate.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'from' => InventorySchema::day(),
                'through' => InventorySchema::day('The last day, itself too; from alone is one day. At most 100 days.'),
            ],
            'required' => ['from'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'days' => InventorySchema::listOf(FoodSchema::day([
                'orderedLunch' => FoodSchema::orNull(FoodSchema::ordered()),
            ])),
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
        return 'GetFoodDays';
    }

    public function useCase(): string
    {
        return GetFoodDaysUseCase::class;
    }
}
