<?php

declare(strict_types=1);

namespace App\Application\AddItem\Component;

use App\Application\Shared\Inventory\InventoryInput;
use App\Domain\Input;
use App\Domain\Problem;

/** The item to add. */
final readonly class CheckItem
{
    public function __invoke(Input $input): Input|Problem
    {
        $given = InventoryInput::given($input->data, InventoryInput::singleItemFields(), ['name']);

        return $given instanceof Problem ? $given : new Input(['input' => $given]);
    }
}
