<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\SaveMeal\SaveMeal as SaveMealUseCase;
use App\Application\Shared\Food\FoodInput;
use App\Presentation\Http\Mcp\Tool;

final class SaveMeal implements Tool
{
    public function name(): string
    {
        return 'save_meal';
    }

    public function description(): string
    {
        return 'Tell what the owner ate at a meal of a day. The lines take the place of what is known of that meal; '
            . 'with add they are added to it, also to a lunch as it was ordered. No lines: nothing was eaten. When '
            . 'the owner says that they ate today\'s ordered lunch, save LUNCH with each dish of its orderedLunch '
            . '(get_food_days), one portion of each unless they say otherwise; never before they say so. A past '
            . 'day\'s ordered lunch counts by itself, so save it only when it was eaten otherwise. Each line is one '
            . 'of: a food (foodId) with its amount, a usual meal (one line, with amount portions of it: two '
            . 'coffees), a dish ordered from Teletál, or a name with its values for something eaten once. Look with '
            . 'find_foods first; ask the owner when it is not clear how much it was, and say which values are your '
            . 'estimate.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'day' => InventorySchema::day('None to come.'),
                'meal' => InventorySchema::oneOf(FoodInput::MEALS)
                    + ['description' => 'SNACK is all the snacks of the day.'],
                'lines' => InventorySchema::listOf(FoodSchema::lineGiven()) + ['maxItems' => FoodInput::MAX_LINES],
                'add' => ['type' => 'boolean', 'default' => false],
            ],
            'required' => ['day', 'meal', 'lines'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record(['day' => FoodSchema::day()]);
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
        return 'SaveMeal';
    }

    public function useCase(): string
    {
        return SaveMealUseCase::class;
    }
}
