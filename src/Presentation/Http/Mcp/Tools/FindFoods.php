<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\FindFoods\FindFoods as FindFoodsUseCase;
use App\Presentation\Http\Mcp\Tool;

final class FindFoods implements Tool
{
    public function name(): string
    {
        return 'find_foods';
    }

    public function description(): string
    {
        return 'The owner\'s own table of foods, by words of their names (without words, all of it), and every '
            . 'usual meal, such as the usual breakfast. Look here before save_meal: a food that is there is '
            . 'entered by its ID. unit says what the values are for: GRAM is 100 grams, PIECE one piece, PORTION '
            . 'one portion.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'words' => InventorySchema::text('All of them are in one of its names; accents do not matter.'),
            ],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record([
            'foods' => InventorySchema::listOf(FoodSchema::food()),
            'usualMeals' => InventorySchema::listOf(FoodSchema::usualMeal()),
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
        return 'FindFoods';
    }

    public function useCase(): string
    {
        return FindFoodsUseCase::class;
    }
}
