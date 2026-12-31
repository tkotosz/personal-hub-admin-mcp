<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\RemoveMeal\RemoveMeal as RemoveMealUseCase;
use App\Application\Shared\Food\FoodInput;
use App\Presentation\Http\Mcp\Tool;

final class RemoveMeal implements Tool
{
    public function name(): string
    {
        return 'remove_meal';
    }

    public function description(): string
    {
        return 'Forget what was told of a meal of a day: then nobody told of it yet, and its ordered dishes wait '
            . 'to be eaten again. For a meal the owner skipped use save_meal without lines instead.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'day' => InventorySchema::day(),
                'meal' => InventorySchema::oneOf(FoodInput::MEALS),
            ],
            'required' => ['day', 'meal'],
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
        return true;
    }

    public function operation(): string
    {
        return 'RemoveMeal';
    }

    public function useCase(): string
    {
        return RemoveMealUseCase::class;
    }
}
