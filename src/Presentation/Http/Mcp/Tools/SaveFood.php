<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\SaveFood\SaveFood as SaveFoodUseCase;
use App\Application\Shared\Food\FoodInput;
use App\Presentation\Http\Mcp\Tool;

final class SaveFood implements Tool
{
    public function name(): string
    {
        return 'save_food';
    }

    public function description(): string
    {
        return 'Add a food to the owner\'s table, or correct one (id, with all of its fields: what is left out is '
            . 'emptied). First look with find_foods, so that it is not there already. For a new food look its '
            . 'values up (the label the owner sent, a food table), show them with their source, and save only '
            . 'after the owner says yes. Meals already entered keep the values they have.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'id' => InventorySchema::text('Of the food to correct, from find_foods.'),
                'name' => InventorySchema::text('What the owner calls it.'),
                'otherNames' => InventorySchema::listOf(InventorySchema::text())
                    + ['maxItems' => FoodInput::MAX_NAMES, 'description' => 'What the owner calls it too.'],
                'unit' => InventorySchema::oneOf(FoodInput::UNITS)
                    + ['description' => 'What the values are for: 100 grams, one piece, one portion.'],
                'values' => FoodSchema::valuesGiven(),
                'source' => InventorySchema::text(
                    'Where the values come from: "the label", "the owner\'s estimate", a food table by name.',
                ),
            ],
            'required' => ['name', 'unit', 'values', 'source'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        return InventorySchema::record(['food' => FoodSchema::food()]);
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
        return 'SaveFood';
    }

    public function useCase(): string
    {
        return SaveFoodUseCase::class;
    }
}
