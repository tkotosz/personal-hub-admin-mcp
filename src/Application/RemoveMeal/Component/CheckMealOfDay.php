<?php

declare(strict_types=1);

namespace App\Application\RemoveMeal\Component;

use App\Application\Shared\Food\FoodInput;
use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

/** Which meal it is. */
final readonly class CheckMealOfDay
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'day' => InventoryInput::day(...),
            'meal' => InventoryInput::oneOf(FoodInput::MEALS),
        ], ['day', 'meal']);

        return $given instanceof Problem ? $given : new Input(['day' => $given['day'], 'kind' => $given['meal']]);
    }
}
