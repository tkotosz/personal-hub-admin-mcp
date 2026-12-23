<?php

declare(strict_types=1);

namespace App\Application\FindFoods\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The words to look for: none is every food. */
final readonly class CheckWords
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, ['words' => InventoryInput::text(InventoryInput::MAX_TEXT)]);

        return $given instanceof Problem ? $given : new Input($given + ['words' => '']);
    }
}
