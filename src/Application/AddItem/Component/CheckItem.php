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
        $given = InventoryInput::given($input->data, InventoryInput::itemFields(), ['name']);
        if ($given instanceof Problem) {
            return $given;
        }
        $purchase = InventoryInput::given($input->data, [
            'purchaseId' => InventoryInput::text(InventoryInput::MAX_TEXT),
        ]);

        return $purchase instanceof Problem ? $purchase : new Input(['input' => $given + $purchase]);
    }
}
