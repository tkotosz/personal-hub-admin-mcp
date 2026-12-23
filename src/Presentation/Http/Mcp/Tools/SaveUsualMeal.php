<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\SaveUsualMeal\SaveUsualMeal as SaveUsualMealUseCase;
use App\Application\Shared\Food\FoodInput;
use App\Presentation\Http\Mcp\Tool;

final class SaveUsualMeal implements Tool
{
    public function name(): string
    {
        return 'save_usual_meal';
    }

    public function description(): string
    {
        return 'Give foods often eaten together a name, such as "usual breakfast", or change one (id, with all of '
            . 'its foods). save_meal then takes it in one line. The foods come from find_foods. Only when the '
            . 'owner asks for it.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'id' => InventorySchema::text('Of the usual meal to change, from find_foods.'),
                'name' => InventorySchema::text('What the owner calls it.'),
                'foods' => InventorySchema::listOf([
                    'type' => 'object',
                    'properties' => [
                        'foodId' => InventorySchema::text('From find_foods.'),
                        'amount' => FoodSchema::amount('Grams, pieces or portions, as the food\'s unit says.'),
                    ],
                    'required' => ['foodId', 'amount'],
                    'additionalProperties' => false,
                ]) + ['minItems' => 1, 'maxItems' => FoodInput::MAX_LINES],
            ],
            'required' => ['name', 'foods'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record(['usualMeal' => FoodSchema::usualMeal()]);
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
        return 'SaveUsualMeal';
    }

    public function useCase(): string
    {
        return SaveUsualMealUseCase::class;
    }
}
