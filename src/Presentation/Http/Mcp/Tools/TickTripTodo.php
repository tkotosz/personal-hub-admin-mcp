<?php

declare(strict_types=1);

namespace App\Presentation\Http\Mcp\Tools;

use App\Application\TickTripTodo\TickTripTodo as TickTripTodoUseCase;
use App\Presentation\Http\Mcp\Tool;

final class TickTripTodo implements Tool
{
    public function name(): string
    {
        return 'tick_trip_todo';
    }

    public function description(): string
    {
        return 'Mark a to-do of a trip as done, or with isDone false as not done after all. Only when the owner '
            . 'said so or you did it for them. stillOpen are the other to-dos of the trip that are not done. When '
            . 'it was asking for the days off and they were approved, set areDaysOffApproved with plan_trip as '
            . 'well. A reminder made for it is not completed by this.';
    }

    /** @return array<string, mixed> */
    public function inputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'tripId' => PlanSchema::tripId(),
                'todoId' => InventorySchema::text('The id of the to-do, from list_trip_year or read_trip_plan.'),
                'isDone' => ['type' => 'boolean', 'default' => true],
            ],
            'required' => ['tripId', 'todoId'],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public function outputSchema(): array
    {
        $todo = [
            'type' => 'object',
            'properties' => [
                'id' => InventorySchema::textOrNull(),
                'what' => InventorySchema::textOrNull(),
                'note' => InventorySchema::textOrNull(),
                'due' => InventorySchema::textOrNull(),
                'dueText' => InventorySchema::textOrNull(),
                'isHard' => ['type' => 'boolean'],
                'phone' => InventorySchema::textOrNull(),
                'isDone' => ['type' => 'boolean'],
            ],
        ];

        return InventorySchema::record([
            'trip' => PlanSchema::trip(),
            'todo' => $todo,
            'stillOpen' => InventorySchema::listOf($todo),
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
        return 'TickTripTodo';
    }

    public function useCase(): string
    {
        return TickTripTodoUseCase::class;
    }
}
