<?php

declare(strict_types=1);

namespace App\Application\SaveUsualMeal\Component;

use App\Application\Shared\Food\FoodInput;
use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The usual meal to keep, changed when it has an ID. */
final readonly class CheckUsualMeal
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'id' => InventoryInput::text(InventoryInput::MAX_TEXT),
            'name' => FoodInput::name(),
            'foods' => FoodInput::listOf(FoodInput::amountOfFood(...), 1, FoodInput::MAX_LINES),
        ], ['name', 'foods']);

        return $given instanceof Problem ? $given : new Input(['input' => $given]);
    }
}
