<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\GetFoodDays\GetFoodDays as GetFoodDaysUseCase;
use App\Presentation\Http\Mcp\MoreOperations;
use App\Presentation\Http\Mcp\Tool;

final class GetFoodDays implements Tool, MoreOperations
{
    public function name(): string
    {
        return 'get_food_days';
    }

    public function description(): string
    {
        return 'What the owner ate, day by day: each meal with its calories, and the lunch ordered from '
            . 'Teletál (also for days to come: what is for lunch). An ordered dish never counts by itself, only '
            . 'once the owner says that they ate it (save_meal). waitingDishes are those of the day and the two '
            . 'before it that nobody ate yet, with the portions left: a day can have dishes ordered for the weekend '
            . 'too. missingMeals are those nobody told of yet, so the day had more than eaten says: never call such '
            . 'a day a light one, nor compare it with target. complete only says that the calories of all that was '
            . 'told are known. On a day to come nothing is eaten yet, whatever eaten says: only its orderedLunch '
            . 'counts. target is how many calories there were to eat: usuallyBurned (a day\'s average in the four '
            . 'weeks before) and the owner\'s goal, which is below zero to lose weight and is set in Admin at '
            . '/food/goal. burned is the whole day\'s from the watch, activities included, and today only so far. A '
            . 'null is not known, never zero. All of it is an estimate: compare weeks, not days, and the weight '
            . '(get_weight) tells whether the target holds.';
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
                ...FoodSchema::energy(),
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

    /** @return list<string> */
    public function moreOperations(): array
    {
        return ['GetBurnedDays'];
    }

    public function useCase(): string
    {
        return GetFoodDaysUseCase::class;
    }
}
