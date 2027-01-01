<?php

declare(strict_types=1);

namespace App\Application\TickTripTodo\Component;

use App\Application\Shared\Bills\BillInput;
use App\Application\Shared\Inventory\InventoryInput;
use App\Application\Shared\Trips\PlanInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The to-do, done unless it is said that it is not. */
final readonly class CheckTodo
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'tripId' => PlanInput::id(),
            'todoId' => PlanInput::id(),
            'isDone' => BillInput::flag(...),
        ], ['tripId', 'todoId']);

        return $given instanceof Problem ? $given : new Input($given + ['isDone' => true]);
    }
}
