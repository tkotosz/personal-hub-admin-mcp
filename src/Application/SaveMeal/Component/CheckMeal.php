<?php

declare(strict_types=1);

namespace App\Application\SaveMeal\Component;

use App\Application\Shared\Food\FoodInput;
use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

/** Which meal it is, and what was eaten: no lines is nothing. */
final readonly class CheckMeal
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, [
            'day' => InventoryInput::day(...),
            'meal' => InventoryInput::oneOf(FoodInput::MEALS),
            'lines' => FoodInput::listOf(FoodInput::line(...), 0, FoodInput::MAX_LINES),
        ], ['day', 'meal', 'lines']);
        if ($given instanceof Problem) {
            return $given;
        }
        $add = $input->data['add'] ?? false;
        if (!is_bool($add)) {
            return new Problem('invalid_input', 'add must be true or false.');
        }
        ['day' => $day, 'meal' => $kind, 'lines' => $lines] = $given;

        return new Input(['input' => ['day' => $day, 'kind' => $kind, 'lines' => $lines, 'add' => $add]]);
    }
}
