<?php

declare(strict_types=1);

namespace App\Application\SaveFood\Component;

use App\Application\Shared\Food\FoodInput;
use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The food to keep, corrected when it has an ID. */
final readonly class CheckFood
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'id' => InventoryInput::text(InventoryInput::MAX_TEXT),
            'name' => FoodInput::name(),
            'otherNames' => FoodInput::names(...),
            'unit' => InventoryInput::oneOf(FoodInput::UNITS),
            'values' => FoodInput::values(...),
            'source' => FoodInput::name(),
        ], ['name', 'unit', 'values', 'source']);

        return $given instanceof Problem ? $given : new Input(['input' => $given]);
    }
}
